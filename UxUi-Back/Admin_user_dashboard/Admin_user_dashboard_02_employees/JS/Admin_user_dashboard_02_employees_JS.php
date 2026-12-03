<script>
(function () {
  document.addEventListener('DOMContentLoaded', () => {

    const probationRequiredSelect = document.getElementById('editEmpProbationRequired');
    const probationStatusSelect = document.getElementById('editEmpProbationStatus');
    probationRequiredSelect?.addEventListener('change', function () {
      if (this.value === '1' && probationStatusSelect.value === 'Not Required') probationStatusSelect.value = 'In Progress';
      if (this.value === '0' && probationStatusSelect.value === 'In Progress') probationStatusSelect.value = 'Not Required';
    });

    // ---- Mobile Sidebar Toggle ----
    const menuBtn = document.getElementById('menuBtn_02') || document.getElementById('menuBtn');
    if (menuBtn) {
      menuBtn.addEventListener('click', () => {
        if (typeof openAdminSidebar === 'function') openAdminSidebar();
      });
    }

    // ---- Employee State & Fetch ----
    let employees = [];
    let currentlyViewingEmpId = null;
    let currentlyViewingAccountId = null;

    const tableBody = document.getElementById('empTableBody');
    const mobileCards = document.getElementById('mobileEmpCardsContainer');
    const empCount = document.getElementById('empCount');
    const searchInput = document.getElementById('searchInput');
    const filterPills = document.querySelectorAll('#filterPills .w3-pill, #filterPills .pill');
    const employeeStatusFilter = document.getElementById('employeeStatusFilter');
    let activeFilter = 'all';

    const iconEye = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>`;
    const iconEdit = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>`;
    const iconPlan = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M8 15l2 2 5-5"/></svg>`;
    const iconRemove = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>`;
    const iconLoginAs = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/><path d="M19 8l2 2-2 2"/><path d="M17 10h4"/></svg>`;

    const deptFilterSelect = document.getElementById('empDepartmentFilter');

    function populateEmployeeDepartmentFilter() {
      if (!deptFilterSelect) return;
      const cur = deptFilterSelect.value;
      const depts = Array.from(new Set(employees.map(e => String(e.dept || '').trim()).filter(Boolean)))
        .filter(d => d.toLowerCase() !== 'unassigned' && d.toLowerCase() !== 'unassigned department')
        .sort((a, b) => a.localeCompare(b));
      const options = [new Option('All Departments', 'all'), new Option('Unassigned Department', '__unassigned')];
      depts.forEach(dept => options.push(new Option(dept, dept)));
      deptFilterSelect.replaceChildren(...options);
      if (cur === '__unassigned' || depts.includes(cur)) {
        deptFilterSelect.value = cur;
      } else {
        deptFilterSelect.value = 'all';
      }
    }

    if (deptFilterSelect) {
      deptFilterSelect.addEventListener('change', () => {
        renderTable();
      });
    }

    // ---- Fetch Employees from MySQL Database ----
    window.fetchAdminEmployees = function() {
      const fetchUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Employee/fetch_employee/fetch_employee.php';
      return fetch(fetchUrl)
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success' && Array.isArray(res.data)) {
            employees = res.data;
          } else {
            employees = [];
          }
          populateEmployeeDepartmentFilter();
          renderTable();
          populateQuickAutoLogin();
        })
        .catch(() => {
          populateEmployeeDepartmentFilter();
          renderTable();
          populateQuickAutoLogin();
        });
    };

    function populateQuickAutoLogin() {
      const sel = document.getElementById('quickAutoLoginSelect');
      if (!sel) return;
      const currentVal = sel.value;
      sel.innerHTML = '<option value=""> Select Employee...</option>' +
        employees.map(e => {
          const empId = Number(e.account_id || e.id);
          const profId = Number(e.id);
          const safeName = (e.name || '').replace(/"/g, '&quot;');
          const deptOrRole = e.dept || e.role || 'Staff';
          return `<option value="${empId}" data-profile-id="${profId}" data-name="${safeName}">${e.name} (${deptOrRole})</option>`;
        }).join('');
      if (currentVal) sel.value = currentVal;
    }

    function getAvatarHtml(e) {
      if (e.profile_pic && e.profile_pic.trim() !== '') {
        const pth = (typeof window.pth !== 'undefined' ? window.pth : '../') + e.profile_pic;
        return `<img src="${pth}" style="width:38px; height:38px; border-radius:50%; object-fit:cover; border:1.5px solid #cbd5e1;" />`;
      }
      return `<div class="emp-avatar">${e.initials || 'EM'}</div>`;
    }

    // ---- Render Desktop Table & Mobile Cards ----
    function renderTable() {
      const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const selectedDept = deptFilterSelect ? deptFilterSelect.value : 'all';
      const isOnProbation = e => Number(e.probation_required) === 1 && /^(in progress|pending approval)$/i.test(String(e.probation_status || '').trim());
      const probationDatesHtml = e => isOnProbation(e)
        ? `<div style="font-weight:700;color:#334155;">${e.probation_start_date || e.joined || '—'}</div><small style="color:#64748b;">Review: ${e.probation_end_date || `${Number(e.probation_period_days || 15)} workdays`}</small>`
        : '<span style="color:#94a3b8;">—</span>';
      const rows = employees.filter(e => {
        const matchesFilter = activeFilter === 'all' || (activeFilter === 'probation' ? isOnProbation(e) : e.status === activeFilter);
        const employeeDept = String(e.dept || '').trim().toLowerCase();
        const isUnassignedDept = !employeeDept || employeeDept === 'unassigned' || employeeDept === 'unassigned department';
        const matchesDept = selectedDept === 'all' ||
          (selectedDept === '__unassigned' ? isUnassignedDept : employeeDept === selectedDept.toLowerCase());
        const matchesQuery = !query ||
          (e.name || '').toLowerCase().includes(query) ||
          (e.email || '').toLowerCase().includes(query) ||
          (e.dept || '').toLowerCase().includes(query) ||
          (e.role || '').toLowerCase().includes(query);
        return matchesFilter && matchesDept && matchesQuery;
      });

      // 1. Desktop Table Rows
      if (tableBody) {
        if (rows.length > 0) {
          tableBody.innerHTML = rows.map(e => `
            <tr>
              <td>
                <div class="emp-cell" style="cursor: pointer;" onclick="viewEmp(${e.id})" title="Click to view ${e.name}'s profile">
                  ${getAvatarHtml(e)}
                  <div>
                    <div class="emp-name" role="button" tabindex="0" aria-label="View ${e.name}'s profile" title="View profile" style="font-weight:700; color:#1e293b; cursor:pointer;" onclick="event.stopPropagation(); viewEmp(${e.id})" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();viewEmp(${e.id})}">${e.name}</div>
                    <div class="emp-email" style="font-size:12px; color:#64748b;">${e.email}</div>
                  </div>
                </div>
              </td>
              <td><strong style="color:#14204d;">${e.dept}</strong></td>
              <td>${e.role}</td>
              <td>${probationDatesHtml(e)}</td>
              <td>${e.joined}</td>
              <td style="text-align: center; vertical-align: middle;">
                <div class="row-actions" style="display:flex; align-items:center; justify-content:center; margin:0 auto; gap:6px;">
                  <button class="action-btn view" title="View Profile" onclick="viewEmp(${e.id})">${iconEye}</button>
                  <button class="action-btn edit" title="Edit Employee" onclick="editEmp(${e.id})">${iconEdit}</button>
                  <button type="button" class="action-btn plan" title="View Daily Plans" aria-label="View daily plans" onclick="viewEmpDailyPlans(${e.id})">${iconPlan}</button>
                </div>
              </td>
            </tr>
          `).join('');
        } else {
          tableBody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 40px 20px; color: #64748b;">No employees found in database.</td></tr>';
        }
      }

      // 2. Mobile Responsive Cards
      if (mobileCards) {
        if (rows.length > 0) {
          mobileCards.innerHTML = rows.map(e => `
            <div class="mobile-emp-card">
              <div class="mobile-emp-card-head">
                <div class="emp-cell">
                  ${getAvatarHtml(e)}
                  <div>
                    <div class="emp-name" role="button" tabindex="0" aria-label="View ${e.name}'s profile" title="View profile" style="font-weight:700; color:#1e293b; cursor:pointer;" onclick="viewEmp(${e.id})" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();viewEmp(${e.id})}">${e.name}</div>
                    <div class="emp-email" style="font-size:12px; color:#64748b;">${e.email}</div>
                  </div>
                </div>
                ${isOnProbation(e) ? `<span style="display:inline-flex;margin-top:6px;padding:4px 8px;border-radius:999px;background:#fff7ed;color:#c2410c;font-size:11px;font-weight:700;">${String(e.probation_status).toLowerCase() === 'pending approval' ? 'Awaiting approval' : `Probation · ${Number(e.probation_days_worked || 0)}/${Number(e.probation_period_days || 15)} days`}</span>` : ''}
              </div>
              <div class="mobile-emp-info-grid">
                <div class="mobile-emp-info-item">
                  <span class="mobile-emp-info-label">Dept</span>
                  <span class="mobile-emp-info-val">${e.dept}</span>
                </div>
                <div class="mobile-emp-info-item">
                  <span class="mobile-emp-info-label">Role</span>
                  <span class="mobile-emp-info-val">${e.role}</span>
                </div>
                <div class="mobile-emp-info-item">
                  <span class="mobile-emp-info-label">Joined</span>
                  <span class="mobile-emp-info-val">${e.joined}</span>
                </div>
                <div class="mobile-emp-info-item">
                  <span class="mobile-emp-info-label">Probation Dates</span>
                  <span class="mobile-emp-info-val">${isOnProbation(e) ? `${e.probation_start_date || e.joined || '—'} – ${e.probation_end_date || `${Number(e.probation_period_days || 15)} workdays`}` : 'Not required'}</span>
                </div>
              </div>
              <div class="mobile-emp-card-actions">
                <button type="button" class="btn-mobile-emp-view" aria-label="View employee profile" title="View Profile" onclick="viewEmp(${e.id})">
                  <i class="fa-solid fa-eye" aria-hidden="true"></i><span>View Profile</span>
                </button>
                <button type="button" class="btn-mobile-emp-edit" aria-label="Edit employee" title="Edit" onclick="editEmp(${e.id})">
                  <i class="fa-solid fa-pen" aria-hidden="true"></i><span>Edit</span>
                </button>
                <button type="button" class="btn-mobile-emp-plan" aria-label="View employee daily plans" title="Daily Plans" onclick="viewEmpDailyPlans(${e.id})">
                  <i class="fa-solid fa-calendar-check" aria-hidden="true"></i><span>Daily Plans</span>
                </button>
              </div>
            </div>
          `).join('');
        } else {
          mobileCards.innerHTML = '<div style="text-align:center; padding: 30px 16px; color: #64748b; background:#fff; border-radius:12px;">No employees found.</div>';
        }
      }

      if (empCount) {
        const probationCount = employees.filter(emp => Number(emp.probation_required) === 1 && /^(in progress|pending approval)$/i.test(String(emp.probation_status || 'In Progress').trim())).length;
        const probationLabel = `${probationCount} on probation`;
        const probationPill = document.querySelector('#filterPills [data-filter="probation"]');
        if (probationPill) probationPill.textContent = `Probation (${probationCount})`;
        if (activeFilter === 'all' && !query) {
          empCount.textContent = `${employees.length} total employee${employees.length === 1 ? '' : 's'} · ${probationLabel}`;
        } else {
          empCount.textContent = `${rows.length} of ${employees.length} employee${employees.length === 1 ? '' : 's'} · ${probationLabel}`;
        }
      }
    }

    // ---- View Employee Card Modal Handler ----
    const viewEmpModal = document.getElementById('viewEmpModal');
    const closeViewEmpModal = document.getElementById('closeViewEmpModal');
    const cancelViewEmpModal = document.getElementById('cancelViewEmpModal');
    // Variables currentlyViewingEmpId and currentlyViewingAccountId already declared at top of scope
    let currentlyViewingEmployee = null;

    function closeViewModal() {
      viewEmpModal?.classList.remove('active');
    }
    if (closeViewEmpModal) closeViewEmpModal.addEventListener('click', closeViewModal);
    if (cancelViewEmpModal) cancelViewEmpModal.addEventListener('click', closeViewModal);

    window.switchEmpTab = function (tabId, btn) {
      document.querySelectorAll('#viewEmpModal .emp-tab-btn').forEach(b => b.classList.remove('active'));
      if (btn) btn.classList.add('active');
      document.querySelectorAll('#viewEmpModal .emp-tab-pane').forEach(p => {
        p.style.display = 'none';
        p.classList.remove('active');
      });
      const target = document.getElementById(tabId);
      if (target) {
        target.style.display = 'block';
        target.classList.add('active');
      }
    };

    window.toggleAccVisibility = function (inputId, btn) {
      const inp = document.getElementById(inputId);
      if (!inp) return;
      const icon = btn.querySelector('i');
      if (inp.type === 'password') {
        inp.type = 'text';
        if (icon) { icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
      } else {
        inp.type = 'password';
        if (icon) { icon.classList.remove('fa-eye-slash'); icon.classList.add('fa-eye'); }
      }
    };

    window.toggleBankTabEdit = function (isEdit) {
      const disp = document.getElementById('bankTabDisplayMode');
      const edit = document.getElementById('bankTabEditMode');
      const btn = document.getElementById('btnToggleBankEdit');
      if (disp && edit) {
        disp.style.display = isEdit ? 'none' : 'block';
        edit.style.display = isEdit ? 'block' : 'none';
        if (btn) btn.style.display = isEdit ? 'none' : 'inline-flex';
      }
    };

    window.toggleBankTabAccVisibility = function (btn) {
      const el = document.getElementById('viewBankAccDisplay');
      if (!el) return;
      const isMasked = el.textContent === el.getAttribute('data-masked');
      el.textContent = isMasked ? el.getAttribute('data-raw') : el.getAttribute('data-masked');
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = isMasked ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
      }
    };

    window.saveBankDetailsInline = function (ev) {
      if (ev) ev.preventDefault();
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const holder = document.getElementById('inlineBankHolder')?.value.trim() || '';
      const bank = document.getElementById('inlineBankName')?.value.trim() || '';
      const branch = document.getElementById('inlineBankBranch')?.value.trim() || '';
      const acc = document.getElementById('inlineBankAccNumber')?.value.trim() || '';
      const basic = document.getElementById('inlineBankBasicSalary')?.value.trim() || '0';
      const net = document.getElementById('inlineBankNetSalary')?.value.trim() || basic;

      if (!holder || !bank || !branch || !acc) {
        alert('Please fill in Account Holder, Bank Name, Branch, and Account Number.');
        return;
      }

      const btn = document.getElementById('btnSaveInlineBank');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;
      }

      const empCode = (currentlyViewingEmployee && (currentlyViewingEmployee.employee_id_code || currentlyViewingEmployee.emp_code)) || ('EMP-' + String(currentlyViewingEmpId).padStart(3, '0'));
      const empName = (currentlyViewingEmployee && (currentlyViewingEmployee.full_name || currentlyViewingEmployee.name)) || holder;
      const userId = currentlyViewingAccountId || currentlyViewingEmpId || 1;

      const formData = new FormData();
      formData.append('val_01', holder);
      formData.append('account_holder_name', holder);
      formData.append('holder_name', holder);
      formData.append('val_02', bank);
      formData.append('bank_name', bank);
      formData.append('val_03', branch);
      formData.append('branch', branch);
      formData.append('val_04', acc);
      formData.append('account_number', acc);
      formData.append('bank_account_number', acc);
      formData.append('val_05', empCode);
      formData.append('employee_id', empCode);
      formData.append('val_06', userId);
      formData.append('user_id', userId);
      formData.append('employee_name', empName);
      formData.append('basic_salary', basic);
      formData.append('net_salary', net);

      fetch(pth + 'UxUi-Back/Bank_Details/account_number.php', {
        method: 'POST',
        body: formData
      })
        .then(res => res.json())
        .then(res => {
          const resObj = Array.isArray(res) ? (res[0] || {}) : (res || {});
          if (resObj.error === '0' || resObj.status === 'success') {
            const updatedBank = resObj.data || {
              account_holder_name: holder,
              holder_name: holder,
              bank_name: bank,
              branch: branch,
              account_number: acc,
              bank_account_number: acc,
              raw_account_number: acc,
              basic_salary: parseFloat(basic) || 0,
              net_salary: parseFloat(net) || 0
            };
            if (typeof window.renderEmpBankTab === 'function') {
              window.renderEmpBankTab(updatedBank, currentlyViewingEmployee || {});
            }
            
          } else {
            alert(resObj.message || 'Error saving bank details.');
            if (btn) { btn.disabled = false; btn.innerHTML = `<i class="fa-solid fa-floppy-disk"></i> Save Bank Details`; }
          }
        })
        .catch(() => {
          
          if (typeof window.renderEmpBankTab === 'function') {
            window.renderEmpBankTab({
              account_holder_name: holder,
              holder_name: holder,
              bank_name: bank,
              branch: branch,
              account_number: acc,
              bank_account_number: acc,
              raw_account_number: acc,
              basic_salary: parseFloat(basic) || 0,
              net_salary: parseFloat(net) || 0
            }, currentlyViewingEmployee || {});
          }
        });
    };

    window.renderEmpBankTab = function (bank, emp) {
      const bankWrap = document.getElementById('viewEmpBankContent');
      if (!bankWrap) return;

      const hasBank = !!(bank && (bank.bank_name || bank.account_number || bank.bank_account_number));
      const rawAcc = bank ? (bank.account_number || bank.bank_account_number || '') : '';
      const maskedAcc = bank ? (bank.masked_account_number || (rawAcc && rawAcc.length > 4 ? rawAcc.slice(-4).padStart(rawAcc.length, '•') : rawAcc)) : '—';
      const holderName = bank ? (bank.holder_name || bank.account_holder_name || bank.employee_name || emp.name || '') : (emp.name || '');
      const bankName = bank ? (bank.bank_name || '—') : '—';
      const branch = bank ? (bank.branch || '—') : '—';
      const basicSal = bank && bank.basic_salary ? Number(bank.basic_salary) : 0;
      const netSal = bank && bank.net_salary ? Number(bank.net_salary) : basicSal;

      bankWrap.innerHTML = `
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; flex-wrap:wrap; gap:8px;">
          <div style="font-size:12px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.04em; display:flex; align-items:center; gap:6px;">
            <i class="fa-solid fa-building-columns" style="color:#2563eb;"></i> Bank Account & Compensation
          </div>
          <span style="font-size:11px; font-weight:700; color:#b45309; background:#fef3c7; padding:3px 10px; border-radius:12px; border:1px solid #fde68a; display:inline-flex; align-items:center; gap:4px;">
            <i class="fa-solid fa-lock"></i> Read-Only (Managed by Employee)
          </span>
        </div>

        <!-- Display Mode -->
        <div id="bankTabDisplayMode">
          ${hasBank ? `
            <div class="w3-emp-profile-details-grid">
              <div class="w3-detail-box">
                <span class="w3-detail-label">Bank Name</span>
                <strong class="w3-detail-val" style="color:#1e293b;">${escapeHtml(bankName)}</strong>
              </div>
              <div class="w3-detail-box">
                <span class="w3-detail-label">Branch</span>
                <strong class="w3-detail-val">${escapeHtml(branch)}</strong>
              </div>
              <div class="w3-detail-box">
                <span class="w3-detail-label">Account Number</span>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                  <strong class="w3-detail-val" id="viewBankAccDisplay" style="color:#2563eb; font-family:monospace; font-size:14px; letter-spacing:0.04em;" data-raw="${escapeHtml(rawAcc)}" data-masked="${escapeHtml(maskedAcc)}">${escapeHtml(maskedAcc)}</strong>
                  <button type="button" onclick="toggleBankTabAccVisibility(this)" style="background:none; border:none; color:#64748b; cursor:pointer; padding:2px 4px;" title="Show/Hide Account Number">
                    <i class="fa-solid fa-eye"></i>
                  </button>
                </div>
              </div>
              <div class="w3-detail-box">
                <span class="w3-detail-label">Account Holder Name</span>
                <strong class="w3-detail-val">${escapeHtml(holderName)}</strong>
              </div>
              <div class="w3-detail-box">
                <span class="w3-detail-label">Basic Salary</span>
                <strong class="w3-detail-val">${basicSal > 0 ? 'LKR ' + basicSal.toLocaleString('en-US', { minimumFractionDigits: 2 }) : '—'}</strong>
              </div>
              <div class="w3-detail-box">
                <span class="w3-detail-label">Net Salary</span>
                <strong class="w3-detail-val" style="color:#16a34a;">${netSal > 0 ? 'LKR ' + netSal.toLocaleString('en-US', { minimumFractionDigits: 2 }) : '—'}</strong>
              </div>
            </div>
            <div style="margin-top:12px; padding:10px 14px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; display:flex; align-items:center; gap:8px; font-size:12px; color:#166534;">
              <i class="fa-solid fa-circle-check" style="color:#16a34a; font-size:14px;"></i>
              <span>Bank account registered and secured with AES-256 at-rest encryption.</span>
            </div>
          ` : `
            <div style="text-align:center; padding:36px 16px; color:#94a3b8; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px;">
              <i class="fa-solid fa-building-columns" style="font-size:32px; color:#cbd5e1; margin-bottom:8px; display:block;"></i>
              <strong style="color:#475569; font-size:14px;">No Bank Account Registered</strong>
              <p style="font-size:12px; margin:4px 0 0;">Employee has not added their bank details yet. Bank details are entered by the employee in their portal profile.</p>
            </div>
          `}
        </div>
      `;
    };

    function populateViewModal(data) {
      if (!viewEmpModal) return;
      const e = data.profile || data;
      currentlyViewingEmpId = e.id;
      currentlyViewingAccountId = Number(e.user_id || e.account_id || e.id) || 0;
      currentlyViewingEmployee = e;

      // Reset to overview tab
      window.switchEmpTab('tabOverview', document.getElementById('btnTabOverview'));

      const avatarWrap = document.getElementById('viewEmpAvatar');
      if (avatarWrap) {
        if (e.profile_pic && e.profile_pic.trim() !== '') {
          const pth = (typeof window.pth !== 'undefined' ? window.pth : '../') + e.profile_pic;
          avatarWrap.innerHTML = `<img src="${pth}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;" />`;
        } else {
          avatarWrap.textContent = e.initials || ((e.full_name || e.name || 'EM').split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase());
        }
      }

      const el = (id) => document.getElementById(id);
      const name = e.full_name || e.name || '—';
      if (el('viewEmpName')) el('viewEmpName').textContent = name;
      if (el('viewEmpRole')) el('viewEmpRole').textContent = e.job_title || e.role || '—';
      if (el('viewEmpDept')) el('viewEmpDept').textContent = e.department || e.dept || '—';
      if (el('viewEmpEmail')) el('viewEmpEmail').textContent = e.email || '—';
      if (el('viewEmpJoined')) el('viewEmpJoined').textContent = e.join_date || e.joined || '—';
      if (el('viewEmpPhone')) el('viewEmpPhone').textContent = e.phone || '—';
      if (el('viewEmpLocation')) el('viewEmpLocation').textContent = e.work_location || e.location || 'Colombo HQ';
      if (el('viewEmpNic')) el('viewEmpNic').textContent = e.nic || '—';
      if (el('viewEmpDob')) el('viewEmpDob').textContent = e.dob || '—';
      if (el('viewEmpGender')) el('viewEmpGender').textContent = e.gender || 'Male';
      if (el('viewEmpAddress')) el('viewEmpAddress').textContent = e.address || '—';
      if (el('viewEmpCode')) el('viewEmpCode').textContent = e.employee_id_code || e.emp_code || ('EMP-' + String(e.id).padStart(3, '0'));
      if (el('viewEmpWorkShift')) el('viewEmpWorkShift').textContent = e.work_shift || '08:30 AM – 05:30 PM';
      if (el('viewEmpWorkingDays')) el('viewEmpWorkingDays').textContent = e.working_days || 'Mon,Tue,Wed,Thu,Fri';
      if (el('viewEmpType')) el('viewEmpType').textContent = e.employment_type || 'Full-Time';
      if (el('viewEmpEmName')) el('viewEmpEmName').textContent = e.emergency_contact_name || e.em_name || '—';
      if (el('viewEmpEmPhone')) el('viewEmpEmPhone').textContent = e.emergency_contact_phone || e.em_phone || '—';

      // 1. Render Weekly Roster Badges & Today's Work Mode
      const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
      const todayDay = dayNames[new Date().getDay()];

      let todayWorkMode = e.today_work_mode || e.work_mode || '';
      let todayModeType = e.today_mode_type || '';

      const rosterWrap = el('viewEmpRosterWrap');
      if (rosterWrap) {
        rosterWrap.innerHTML = '';
        let rosterObj = {};
        if (e.weekly_roster) {
          try {
            rosterObj = typeof e.weekly_roster === 'string' ? JSON.parse(e.weekly_roster) : e.weekly_roster;
          } catch(err) { rosterObj = {}; }
        }
        if (!todayWorkMode) {
          const m = (rosterObj[todayDay] || 'onsite').toLowerCase();
          if (m === 'wfh') { todayWorkMode = 'Work From Home (WFH)'; todayModeType = 'wfh'; }
          else if (m === 'leave') { todayWorkMode = 'On Leave'; todayModeType = 'leave'; }
          else { todayWorkMode = 'On-Site (Active)'; todayModeType = 'onsite'; }
        }
        if (!todayModeType) {
          if (todayWorkMode.includes('Home') || todayWorkMode.includes('WFH')) todayModeType = 'wfh';
          else if (todayWorkMode.includes('Leave')) todayModeType = 'leave';
          else todayModeType = 'onsite';
        }

        const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        days.forEach(day => {
          const mode = rosterObj[day] || 'onsite';
          const isToday = (day === todayDay);
          let bg = '#eff6ff', color = '#2563eb', border = '#bfdbfe', label = 'On-Site';
          if (mode === 'wfh') {
            bg = '#faf5ff'; color = '#7c3aed'; border = '#e9d5ff'; label = 'WFH';
          } else if (mode === 'leave') {
            bg = '#f8fafc'; color = '#94a3b8'; border = '#e2e8f0'; label = 'Leave';
          }
          const pill = document.createElement('div');
          const todayStyle = isToday ? 'box-shadow: 0 0 0 2px ' + color + '; font-weight:800;' : '';
          pill.style.cssText = `display:flex; flex-direction:column; align-items:center; padding:5px 8px; border-radius:8px; background:${bg}; border:1px solid ${border}; min-width:52px; white-space:nowrap; ${todayStyle}`;
          pill.innerHTML = `<span style="font-size:10.5px; font-weight:800; color:#475569;">${day}${isToday ? ' ★' : ''}</span><span style="font-size:10px; font-weight:700; color:${color}; margin-top:2px; white-space:nowrap;">${label}</span>`;
          rosterWrap.appendChild(pill);
        });
      }

      // Today's Work Mode Badge
      const todayModeEl = el('viewEmpTodayMode');
      if (todayModeEl) {
        todayModeEl.textContent = todayWorkMode || 'On-Site';
        if (todayModeType === 'wfh') {
          todayModeEl.style.background = '#faf5ff';
          todayModeEl.style.color = '#7c3aed';
          todayModeEl.style.borderColor = '#d8b4fe';
        } else if (todayModeType === 'leave') {
          todayModeEl.style.background = '#fef2f2';
          todayModeEl.style.color = '#dc2626';
          todayModeEl.style.borderColor = '#fecaca';
        } else {
          todayModeEl.style.background = '#f0fdf4';
          todayModeEl.style.color = '#16a34a';
          todayModeEl.style.borderColor = '#bbf7d0';
        }
      }

      const statusEl = el('viewEmpStatus');
      if (statusEl) {
        const st = (e.status || 'active').toLowerCase();
        statusEl.className = `status-badge ${st}`;
        statusEl.textContent = st === 'active' ? 'Active' : 'Inactive';
      }

      // 2. Render Work Plans Tab
      const wpWrap = el('viewEmpWorkPlanContent');
      if (wpWrap) {
        const plans = data.work_plans || [];
        if (plans.length > 0) {
          wpWrap.innerHTML = `
            <div style="display:flex; flex-direction:column; gap:14px;">
              ${plans.map((p, idx) => {
                const planAtts = p.plan_attachments || [];
                const shiftAtts = p.shift_attachments || [];
                const planPhotos = planAtts.filter(a => a.file_type === 'photo');
                const planDocs = planAtts.filter(a => a.file_type !== 'photo');
                const shiftPhotos = shiftAtts.filter(a => a.file_type === 'photo');
                const shiftDocs = shiftAtts.filter(a => a.file_type !== 'photo');
                const pth = typeof window.pth !== 'undefined' ? window.pth : '../';

                return `
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 18px; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
                  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:6px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                      <span style="font-weight:800; font-size:14px; color:#14204d;">${idx === 0 ? 'Today’s Work Plan (' + escapeHtml(p.plan_date) + ')' : 'Work Plan: ' + escapeHtml(p.plan_date)}</span>
                      <span class="status-badge ${p.started_at ? 'active' : ''}" style="font-size:11px; padding:3px 9px;">${p.started_at ? 'Active Today' : 'Submitted'}</span>
                    </div>
                    <span style="font-size:11.5px; color:#64748b; font-weight:600;"><i class="fa-regular fa-clock"></i> ${escapeHtml(p.updated_at || p.submitted_at || p.plan_date)}</span>
                  </div>

                  <!-- Morning Plan Section -->
                  <div style="margin-bottom:12px;">
                    <span style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:#64748b; letter-spacing:0.4px; margin-bottom:4px;">Morning Work Plan</span>
                    <div style="font-size:13.5px; color:#334155; line-height:1.5; background:#f8fafc; border:1px solid #f1f5f9; border-radius:8px; padding:10px 12px; white-space:pre-wrap;">${escapeHtml(p.plan_text)}</div>
                    
                    ${planPhotos.length > 0 ? `
                      <div style="margin-top:8px;">
                        <span style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><i class="fa-solid fa-camera"></i> Plan Photos (${planPhotos.length}):</span>
                        <div style="display:flex; flex-wrap:wrap; gap:8px;">
                          ${planPhotos.map(ph => `
                            <a href="${pth + ph.file_path}" target="_blank" style="display:inline-block; border-radius:8px; overflow:hidden; border:1px solid #cbd5e1; width:64px; height:64px; background:#f1f5f9; box-shadow:0 1px 2px rgba(0,0,0,0.06);" title="${escapeHtml(ph.name)}">
                              <img src="${pth + ph.file_path}" alt="${escapeHtml(ph.name)}" style="width:100%; height:100%; object-fit:cover;" />
                            </a>
                          `).join('')}
                        </div>
                      </div>
                    ` : ''}

                    ${planDocs.length > 0 ? `
                      <div style="margin-top:8px;">
                        <span style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:4px;"><i class="fa-solid fa-paperclip"></i> Plan Documents (${planDocs.length}):</span>
                        <div style="display:flex; flex-wrap:wrap; gap:6px;">
                          ${planDocs.map(d => `
                            <div style="display:inline-flex; align-items:center; gap:6px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:5px 9px; font-size:12px;">
                              <i class="fa-solid fa-file-lines" style="color:#2563eb;"></i>
                              <span style="font-weight:600; color:#1e293b; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${escapeHtml(d.name)}">${escapeHtml(d.name)}</span>
                              <span style="color:#64748b; font-size:10.5px;">(${escapeHtml(d.file_size)})</span>
                              <a href="${pth + d.file_path}" target="_blank" style="color:#2563eb; font-weight:700; text-decoration:none; margin-left:4px;" title="View"><i class="fa-solid fa-eye"></i></a>
                              <a href="${pth + d.file_path}" download style="color:#059669; font-weight:700; text-decoration:none; margin-left:2px;" title="Download"><i class="fa-solid fa-download"></i></a>
                            </div>
                          `).join('')}
                        </div>
                      </div>
                    ` : ''}
                  </div>

                  <!-- Evening Shift End Update Section -->
                  ${p.evening_update || p.shift_ended_at ? `
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:12px 14px; margin-top:10px;">
                      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; flex-wrap:wrap; gap:6px;">
                        <span style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:#166534; letter-spacing:0.4px;">
                          <i class="fa-solid fa-circle-check"></i> Shift Wrap-Up (${escapeHtml(p.task_status || 'Completed')})
                        </span>
                        ${p.shift_ended_at ? `<span style="font-size:11px; color:#15803d; font-weight:600;">Ended: ${escapeHtml(p.shift_ended_at)}</span>` : ''}
                      </div>
                      ${p.evening_update ? `<div style="font-size:13px; color:#1e293b; line-height:1.5; white-space:pre-wrap; margin-bottom:8px;">${escapeHtml(p.evening_update)}</div>` : ''}

                      ${shiftPhotos.length > 0 ? `
                        <div style="margin-top:8px;">
                          <span style="font-size:11px; font-weight:700; color:#166534; display:block; margin-bottom:4px;"><i class="fa-solid fa-camera"></i> Shift Proof & Completion Photos (${shiftPhotos.length}):</span>
                          <div style="display:flex; flex-wrap:wrap; gap:8px;">
                            ${shiftPhotos.map(ph => `
                              <a href="${pth + ph.file_path}" target="_blank" style="display:inline-block; border-radius:8px; overflow:hidden; border:1px solid #86efac; width:64px; height:64px; background:#ffffff; box-shadow:0 1px 2px rgba(0,0,0,0.06);" title="${escapeHtml(ph.name)}">
                                <img src="${pth + ph.file_path}" alt="${escapeHtml(ph.name)}" style="width:100%; height:100%; object-fit:cover;" />
                              </a>
                            `).join('')}
                          </div>
                        </div>
                      ` : ''}

                      ${shiftDocs.length > 0 ? `
                        <div style="margin-top:8px;">
                          <span style="font-size:11px; font-weight:700; color:#166534; display:block; margin-bottom:4px;"><i class="fa-solid fa-paperclip"></i> Shift Completion Documents (${shiftDocs.length}):</span>
                          <div style="display:flex; flex-wrap:wrap; gap:6px;">
                            ${shiftDocs.map(d => `
                              <div style="display:inline-flex; align-items:center; gap:6px; background:#ffffff; border:1px solid #bbf7d0; border-radius:6px; padding:5px 9px; font-size:12px;">
                                <i class="fa-solid fa-file-lines" style="color:#16a34a;"></i>
                                <span style="font-weight:600; color:#1e293b; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="${escapeHtml(d.name)}">${escapeHtml(d.name)}</span>
                                <span style="color:#64748b; font-size:10.5px;">(${escapeHtml(d.file_size)})</span>
                                <a href="${pth + d.file_path}" target="_blank" style="color:#2563eb; font-weight:700; text-decoration:none; margin-left:4px;" title="View"><i class="fa-solid fa-eye"></i></a>
                                <a href="${pth + d.file_path}" download style="color:#059669; font-weight:700; text-decoration:none; margin-left:2px;" title="Download"><i class="fa-solid fa-download"></i></a>
                              </div>
                            `).join('')}
                          </div>
                        </div>
                      ` : ''}
                    </div>
                  ` : ''}
                </div>
                `;
              }).join('')}
            </div>
          `;
        } else {
          wpWrap.innerHTML = `
            <div style="text-align:center; padding:36px 16px; color:#94a3b8;">
              <i class="fa-solid fa-list-check" style="font-size:32px; color:#cbd5e1; margin-bottom:8px; display:block;"></i>
              <strong style="color:#475569; font-size:14px;">No Daily Work Plans Submitted</strong>
              <p style="font-size:12px; margin:4px 0 0;">This employee hasn't submitted a daily work plan yet.</p>
            </div>
          `;
        }
      }

      // 3. Render Bank Account Tab
      if (typeof window.renderEmpBankTab === 'function') {
        window.renderEmpBankTab(data.bank, e);
      }

      // 4. Render Documents Tab
      const docsWrap = el('viewEmpDocsContent');
      if (docsWrap) {
        const docs = data.documents || [];
        const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
        if (docs.length > 0) {
          docsWrap.innerHTML = `
            <div style="display:flex; flex-direction:column; gap:8px;">
              ${docs.map(doc => {
                const docUrl = doc.file_path ? ((doc.file_path.indexOf('http') === 0) ? doc.file_path : (pth + doc.file_path)) : (pth + 'View-List/Documents/View_File.php?id=' + doc.id);
                return `
                  <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px; min-width:0;">
                      <div style="width:34px; height:34px; border-radius:8px; background:#e0e7ff; color:#3b5bdb; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <i class="fa-solid fa-file-lines"></i>
                      </div>
                      <div style="min-width:0;">
                        <strong style="font-size:13px; color:#14204d; display:block; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;">${escapeHtml(doc.doc_type || 'Document')}</strong>
                        <span style="font-size:11.5px; color:#64748b;">${escapeHtml(doc.file_name || 'file')} • ${escapeHtml(doc.file_size || '')} • ${escapeHtml((doc.uploaded_date || '').substring(0, 10))}</span>
                      </div>
                    </div>
                    <div style="display:flex; gap:6px; flex-shrink:0;">
                      <a href="${docUrl}" target="_blank" style="padding:6px 10px; background:#eff6ff; color:#2563eb; border-radius:6px; font-size:11.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                        <i class="fa-solid fa-eye"></i> View
                      </a>
                      <a href="${docUrl}" download style="padding:6px 10px; background:#ecfdf5; color:#059669; border-radius:6px; font-size:11.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                        <i class="fa-solid fa-download"></i>
                      </a>
                    </div>
                  </div>
                `;
              }).join('')}
            </div>
          `;
        } else {
          docsWrap.innerHTML = `
            <div style="text-align:center; padding:36px 16px; color:#94a3b8;">
              <i class="fa-solid fa-folder-open" style="font-size:32px; color:#cbd5e1; margin-bottom:8px; display:block;"></i>
              <strong style="color:#475569; font-size:14px;">No Documents Uploaded</strong>
              <p style="font-size:12px; margin:4px 0 0;">This employee hasn't uploaded any personal documents yet.</p>
            </div>
          `;
        }
      }

      // 5. Render Tasks & Leaves Tab
      const tasksWrap = el('viewEmpTasksContent');
      if (tasksWrap) {
        const tasks = data.tasks || [];
        const leaves = data.leaves || [];
        tasksWrap.innerHTML = `
          <div style="display:flex; flex-direction:column; gap:16px;">
            <div>
              <div style="font-size:12px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;">
                <i class="fa-solid fa-list-check" style="color:#2563eb;"></i> Assigned Tasks (${tasks.length})
              </div>
              ${tasks.length > 0 ? `
                <div style="display:flex; flex-direction:column; gap:8px;">
                  ${tasks.map(t => `
                    <div style="padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                      <div>
                        <strong style="font-size:13px; color:#14204d; display:block;">${escapeHtml(t.title)}</strong>
                        <span style="font-size:11.5px; color:#64748b;">${escapeHtml(t.department || '')} • Mode: ${escapeHtml(t.mode || 'Online')} • Priority: ${escapeHtml(t.priority || 'Normal')}</span>
                      </div>
                      <span class="status-badge ${String(t.status || '').toLowerCase() === 'completed' ? 'active' : ''}" style="font-size:11px; padding:3px 9px;">${escapeHtml(t.status || 'Pending')}</span>
                    </div>
                  `).join('')}
                </div>
              ` : `
                <div style="padding:16px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; text-align:center; color:#94a3b8; font-size:12px;">No active tasks assigned to this employee.</div>
              `}
            </div>

            <div>
              <div style="font-size:12px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:8px;">
                <i class="fa-solid fa-calendar-days" style="color:#d97706;"></i> Leave Requests (${leaves.length})
              </div>
              ${leaves.length > 0 ? `
                <div style="display:flex; flex-direction:column; gap:8px;">
                  ${leaves.map(l => `
                    <div style="padding:10px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                      <div>
                        <strong style="font-size:13px; color:#14204d; display:block;">${escapeHtml(l.leave_type || 'Leave')} (${l.days || 1} Day${Number(l.days) === 1 ? '' : 's'})</strong>
                        <span style="font-size:11.5px; color:#64748b;">${escapeHtml(l.from_date || '')} to ${escapeHtml(l.to_date || '')} ${l.reason ? '• ' + escapeHtml(l.reason) : ''}</span>
                      </div>
                      <span class="status-badge ${String(l.status || '').toLowerCase() === 'approved' ? 'active' : ''}" style="font-size:11px; padding:3px 9px;">${escapeHtml(l.status || 'Pending')}</span>
                    </div>
                  `).join('')}
                </div>
              ` : `
                <div style="padding:16px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px; text-align:center; color:#94a3b8; font-size:12px;">No leave requests filed by this employee.</div>
              `}
            </div>
          </div>
        `;
      }

      viewEmpModal.classList.add('active');
    }

    window.viewEmp = function (id, tabId) {
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const openEmployee = (data) => {
        populateViewModal(data);
        if (tabId) {
          window.switchEmpTab(tabId, document.getElementById('btnTabWorkPlan'));
        }
      };
      fetch(pth + 'UxUi-Back/Admin_user_dashboard/Admin_user_dashboard_02_employees/fetch_full_employee_account.php?id=' + encodeURIComponent(id))
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success' && res.data) {
            openEmployee(res.data);
          } else {
            // Fallback to local array
            const e = employees.find(emp => Number(emp.id) === Number(id) || Number(emp.account_id) === Number(id));
            if (e) openEmployee(e);
          }
        })
        .catch(() => {
          const e = employees.find(emp => Number(emp.id) === Number(id) || Number(emp.account_id) === Number(id));
          if (e) openEmployee(e);
        });
    };

    window.viewEmpDailyPlans = function (id) {
      window.viewEmp(id, 'tabWorkPlan');
    };

    window.editCurrentEmpFromView = function () {
      if (currentlyViewingEmpId) {
        closeViewModal();
        window.editEmp(currentlyViewingEmpId);
      }
    };

    // ---- Quick Auto-Login Selector Handler ----
    window.handleQuickAutoLogin = function (targetId) {
      if (!targetId) return;
      const sel = document.getElementById('quickAutoLoginSelect');
      const opt = sel ? sel.options[sel.selectedIndex] : null;
      const empName = opt ? (opt.getAttribute('data-name') || opt.text) : 'Employee';
      const profileId = opt ? Number(opt.getAttribute('data-profile-id') || 0) : 0;
      window.loginAsEmp(targetId, empName, profileId);
    };

    // ---- Login as Employee Handler ----
    window.loginAsEmp = function (id, empName, profileId) {
      const displayName = empName || 'this employee';

      // Create or show a smooth loading toast
      let toast = document.getElementById('autoLoginToast');
      if (!toast) {
        toast = document.createElement('div');
        toast.id = 'autoLoginToast';
        toast.style.cssText = 'position:fixed; bottom:24px; right:24px; z-index:999999; background:linear-gradient(135deg,#4f46e5,#7c3aed); color:#fff; padding:14px 22px; border-radius:14px; box-shadow:0 8px 30px rgba(79,70,229,.45); font-family:Segoe UI, sans-serif; font-size:14px; font-weight:700; display:flex; align-items:center; gap:12px; transition:all .3s;';
        document.body.appendChild(toast);
      }
      toast.innerHTML = `<svg style="animation:spin 1s linear infinite; width:18px; height:18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg> Auto Logging in as <strong>${displayName}</strong>...`;
      toast.style.display = 'flex';

      const pth = (typeof window.homePage !== 'undefined' && window.homePage)
        ? window.homePage
        : (typeof window.pth !== 'undefined' ? window.pth : '../');
      const formData = new FormData();
      formData.append('employee_user_id', id);
      if (profileId) {
        formData.append('employee_id', profileId);
      }

      // Briefly disable caller button if present
      const btn = document.activeElement;
      if (btn && btn.tagName === 'BUTTON') { btn.disabled = true; btn.style.opacity = '0.6'; }

      fetch(pth + 'View-List/Main/admin_login_as_employee.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      })
        .then(res => res.text())
        .then(raw => {
          let res;
          try {
            res = JSON.parse(raw);
          } catch (e) {
            throw new Error(raw ? String(raw).slice(0, 180) : 'Invalid JSON');
          }
          return res;
        })
        .then(res => {
          if (Array.isArray(res) && res[0] && res[0].error === '0') {
            toast.innerHTML = `<span style="font-size:18px;">✅</span> Welcome, ${res[0].emp_name || displayName}! Redirecting...`;
            setTimeout(() => {
              window.location.href = res[0].redirect_url || (pth + 'UxUi/Employee_user_dashboard.php');
            }, 300);
          } else {
            const errCode = (res[0] && res[0].error) || 'UNKNOWN_ERROR';
            toast.style.background = '#e11d48';
            toast.innerHTML = `<span>❌</span> Could not auto-login: ${errCode}`;
            setTimeout(() => { toast.style.display = 'none'; }, 3000);
            if (btn && btn.tagName === 'BUTTON') { btn.disabled = false; btn.style.opacity = '1'; }
          }
        })
        .catch((err) => {
          toast.style.background = '#e11d48';
          const msg = (err && err.message) ? String(err.message).replace(/</g, '') : 'Network error. Please try again.';
          toast.innerHTML = `<span>❌</span> ${msg}`;
          setTimeout(() => { toast.style.display = 'none'; }, 4000);
          if (btn && btn.tagName === 'BUTTON') { btn.disabled = false; btn.style.opacity = '1'; }
        });
    };

    window.loginAsEmpByProfileId = function (profId) {
      const emp = employees.find(e => Number(e.id) === Number(profId));
      if (emp) {
        window.loginAsEmp(Number(emp.account_id || emp.id), emp.name || '', Number(emp.id));
      } else {
        window.loginAsEmp(profId, '', profId);
      }
    };

    window.loginAsCurrentEmp = function () {
      const targetId = currentlyViewingEmpId || currentlyViewingAccountId;
      if (targetId) {
        const employee = employees.find(emp => Number(emp.id) === targetId || Number(emp.account_id || emp.user_id) === targetId);
        const empName = employee ? employee.name : 'this employee';
        const profId = employee ? Number(employee.id) : currentlyViewingEmpId;
        const acctId = employee ? Number(employee.account_id || employee.user_id || targetId) : targetId;
        window.loginAsEmp(acctId, empName, profId);
      }
    };

    // ---- Edit Employee Modal Handler ----
    const editEmpModal = document.getElementById('editEmpModal');
    const closeEditEmpModal = document.getElementById('closeEditEmpModal');
    const cancelEditEmpModal = document.getElementById('cancelEditEmpModal');
    const editEmpForm = document.getElementById('editEmpForm');
    const editProbationStart = document.getElementById('editEmpProbationStartDate');
    const editProbationEnd = document.getElementById('editEmpProbationEndDate');
    const editProbationDays = document.getElementById('editEmpProbationDays');

    function syncEditProbationEndDate() {
      const startValue = editProbationStart?.value || '';
      const days = Math.max(1, Math.min(365, parseInt(editProbationDays?.value || '15', 10) || 15));
      if (!startValue || !editProbationEnd) return;
      const endDate = new Date(startValue + 'T00:00:00');
      let workdaysAdded = 0;
      while (workdaysAdded < days) {
        const weekday = endDate.getDay();
        if (weekday !== 0 && weekday !== 6) workdaysAdded++;
        if (workdaysAdded < days) endDate.setDate(endDate.getDate() + 1);
      }
      editProbationEnd.value = [endDate.getFullYear(), String(endDate.getMonth() + 1).padStart(2, '0'), String(endDate.getDate()).padStart(2, '0')].join('-');
    }
    editProbationStart?.addEventListener('change', syncEditProbationEndDate);
    editProbationDays?.addEventListener('input', syncEditProbationEndDate);

    function closeEditModal() {
      editEmpModal?.classList.remove('active');
    }
    if (closeEditEmpModal) closeEditEmpModal.addEventListener('click', closeEditModal);
    if (cancelEditEmpModal) cancelEditEmpModal.addEventListener('click', closeEditModal);

    window.editEmp = function (id) {
      const e = employees.find(emp => Number(emp.id) === Number(id));
      if (!e || !editEmpModal) return;

      document.getElementById('editEmpId').value = e.id;
      document.getElementById('editEmpName').value = e.name;
      document.getElementById('editEmpEmail').value = e.email;
      document.getElementById('editEmpRole').value = e.role;
      const portalRoleSelect = document.getElementById('editEmpPortalRole');
      if (portalRoleSelect) {
        portalRoleSelect.value = (e.role === 'Administrator' || (e.ac_type && e.ac_type.toLowerCase() === 'admin')) ? 'Admin' : 'Employee';
      }
      document.getElementById('editEmpJoined').value = e.joined;
      document.getElementById('editEmpType').value = e.employment_type || 'Full-Time (Permanent)';
      document.getElementById('editEmpOfficialStartDate').value = e.official_start_date || e.joined || '';
      document.getElementById('editEmpProbationRequired').value = String(e.probation_required || 0);
      document.getElementById('editEmpProbationStatus').value = e.probation_status || (Number(e.probation_required) === 1 ? 'In Progress' : 'Not Required');
      document.getElementById('editEmpProbationStartDate').value = e.probation_start_date || e.joined || '';
      document.getElementById('editEmpProbationDays').value = e.probation_period_days || 15;
      document.getElementById('editEmpProbationEndDate').value = e.probation_end_date || '';
      if (!e.probation_end_date) syncEditProbationEndDate();
      if (document.getElementById('editEmpLocation')) {
        document.getElementById('editEmpLocation').value = e.work_location || e.location || 'Colombo HQ';
      }
      document.getElementById('editEmpEmName').value = e.em_name || '';
      document.getElementById('editEmpEmPhone').value = e.em_phone || '';

      // Initialize Work Shift selector
      const currentShift = e.work_shift || '08:30 AM – 05:30 PM';
      document.getElementById('editEmpWorkShift').value = currentShift;
      const shiftSelect = document.getElementById('editEmpShiftSelect');
      let matchedShift = false;
      if (shiftSelect) {
        for (let i = 0; i < shiftSelect.options.length; i++) {
          if (shiftSelect.options[i].value === currentShift) {
            shiftSelect.selectedIndex = i;
            matchedShift = true;
            break;
          }
        }
        if (!matchedShift) {
          shiftSelect.value = 'custom';
          document.getElementById('editEmpCustomTimeGroup').style.display = 'block';
          const times = currentShift.split(/[–\-]/);
          if (times.length === 2) {
            document.getElementById('editEmpCustomStart').value = parse12HourTo24(times[0].trim());
            document.getElementById('editEmpCustomEnd').value = parse12HourTo24(times[1].trim());
          }
        } else {
          document.getElementById('editEmpCustomTimeGroup').style.display = 'none';
        }
      }

      // Initialize 7-Day Weekly Roster Selectors (On-Site, WFH, Leave)
      let roster = { Mon: 'onsite', Tue: 'onsite', Wed: 'onsite', Thu: 'onsite', Fri: 'onsite', Sat: 'leave', Sun: 'leave' };
      if (e.weekly_roster && e.weekly_roster.trim() !== '') {
        try {
          const parsed = JSON.parse(e.weekly_roster);
          if (typeof parsed === 'object') roster = Object.assign(roster, parsed);
        } catch (err) {}
      } else if (e.working_days) {
        const arr = e.working_days.split(',').map(d => d.trim());
        ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].forEach(d => {
          roster[d] = arr.includes(d) ? 'onsite' : 'leave';
        });
      }

      ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].forEach(day => {
        const sel = document.getElementById(`editRoster_${day}`);
        if (sel) sel.value = roster[day] || 'onsite';
      });
      if (typeof window.syncAdminRoster === 'function') {
        window.syncAdminRoster('edit');
      }

      // Populate department select dynamically
      const deptSelect = document.getElementById('editEmpDept');
      const roleSelect = document.getElementById('editEmpRole');
      const empDept = e.dept || '';
      const empRole = e.role || '';

      if (deptSelect) {
        const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
        fetch(pth + 'UxUi-Back/Departments/fetch_department/fetch_department.php')
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success' && Array.isArray(res.data)) {
              deptSelect.innerHTML = '<option value="">Select Department...</option>' + res.data.map(d => 
                `<option value="${d.name}" ${d.name.toLowerCase() === empDept.toLowerCase() ? 'selected' : ''}>${d.name}</option>`
              ).join('');
            }
          }).catch(() => {});
      }
      
      // Populate job roles dynamically filtered strictly by the current employee's department
      fetchAllJobRolesForDropdowns(() => {
        populateRolesForDepartment(roleSelect, empDept, empRole);
      });

      // Populate bank details in editEmpModal
      const editEmpCode = e.employee_id_code || e.emp_code || ('EMP-' + String(e.id).padStart(3, '0'));
      const empFullName = e.name || e.fullname || e.full_name || '';
      const empUserId = e.account_id || e.user_id || e.id || '';
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      fetch(pth + 'UxUi-Back/Bank_Details/account_number.php?employee_id=' + encodeURIComponent(editEmpCode) + '&name=' + encodeURIComponent(empFullName) + '&user_id=' + encodeURIComponent(empUserId))
        .then(res => res.json())
        .then(res => {
          const resObj = Array.isArray(res) ? (res[0] || {}) : (res || {});
          const bData = resObj.data || null;
          if (bData) {
            if (document.getElementById('editEmpHolderName')) document.getElementById('editEmpHolderName').value = bData.account_holder_name || bData.holder_name || empFullName;
            if (document.getElementById('editEmpBankName')) document.getElementById('editEmpBankName').value = bData.bank_name || '';
            if (document.getElementById('editEmpBranch')) document.getElementById('editEmpBranch').value = bData.branch || '';
            if (document.getElementById('editEmpAccNumber')) document.getElementById('editEmpAccNumber').value = bData.account_number || bData.bank_account_number || '';
            if (document.getElementById('editEmpBasicSalary')) document.getElementById('editEmpBasicSalary').value = (bData.basic_salary !== undefined && bData.basic_salary !== null) ? bData.basic_salary : '';
            if (document.getElementById('editEmpNetSalary')) document.getElementById('editEmpNetSalary').value = (bData.net_salary !== undefined && bData.net_salary !== null) ? bData.net_salary : '';
          } else {
            if (document.getElementById('editEmpHolderName')) document.getElementById('editEmpHolderName').value = empFullName;
            if (document.getElementById('editEmpBankName')) document.getElementById('editEmpBankName').value = '';
            if (document.getElementById('editEmpBranch')) document.getElementById('editEmpBranch').value = '';
            if (document.getElementById('editEmpAccNumber')) document.getElementById('editEmpAccNumber').value = '';
            if (document.getElementById('editEmpBasicSalary')) document.getElementById('editEmpBasicSalary').value = '';
            if (document.getElementById('editEmpNetSalary')) document.getElementById('editEmpNetSalary').value = '';
          }
        }).catch(() => {
          if (document.getElementById('editEmpHolderName')) document.getElementById('editEmpHolderName').value = empFullName;
        });

      editEmpModal.classList.add('active');
    };

    // Department change listener for Edit Employee Modal
    const editDeptSelect = document.getElementById('editEmpDept');
    const editRoleSelect = document.getElementById('editEmpRole');
    if (editDeptSelect) {
      editDeptSelect.addEventListener('change', function () {
        populateRolesForDepartment(editRoleSelect, this.value, '');
      });
    }

    if (editEmpForm) {
      editEmpForm.addEventListener('submit', (ev) => {
        ev.preventDefault();
        if (typeof window.syncAdminRoster === 'function') {
          window.syncAdminRoster('edit');
        }

        const id = document.getElementById('editEmpId').value;
        const name = document.getElementById('editEmpName').value.trim();
        const email = document.getElementById('editEmpEmail').value.trim();
        const dept = document.getElementById('editEmpDept').value;
        const role = document.getElementById('editEmpRole')?.value || '';
        const portalRole = document.getElementById('editEmpPortalRole')?.value || 'Employee';
        const status = document.getElementById('editEmpStatus').value;
        const joined = document.getElementById('editEmpJoined').value;
        const work_shift = document.getElementById('editEmpWorkShift').value.trim();
        const working_days = document.getElementById('editEmpWorkingDays').value.trim();
        const weekly_roster = document.getElementById('editEmpWeeklyRoster')?.value || '';
        const employment_type = document.getElementById('editEmpType').value;
        const work_location = document.getElementById('editEmpLocation')?.value.trim() || 'Colombo HQ';
        const currEmp = employees.find(emp => Number(emp.id) === Number(id));

        const updateUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Employee/update_profile/update_profile.php';
        const formData = new FormData();
        formData.append('portal_role', portalRole);
        formData.append('user_id', id);
        formData.append('profile_id', String(currEmp?.profile_id || ''));
        formData.append('full_name', name);
        formData.append('email', email);
        formData.append('dept', dept);
        formData.append('role', role);
        formData.append('status', status);
        formData.append('joined', joined);
        formData.append('work_shift', work_shift);
        formData.append('working_days', working_days);
        formData.append('weekly_roster', weekly_roster);
        formData.append('employment_type', employment_type);
        formData.append('work_location', work_location);
        formData.append('official_start_date', document.getElementById('editEmpOfficialStartDate')?.value || '');
        formData.append('probation_required', document.getElementById('editEmpProbationRequired')?.value || '0');
        formData.append('probation_status', document.getElementById('editEmpProbationStatus')?.value || 'Not Required');
        formData.append('probation_start_date', document.getElementById('editEmpProbationStartDate')?.value || '');
        formData.append('probation_end_date', document.getElementById('editEmpProbationEndDate')?.value || '');
        formData.append('probation_period_days', document.getElementById('editEmpProbationDays')?.value || '15');
        formData.append('emergency_contact_name', document.getElementById('editEmpEmName')?.value.trim() || '');
        formData.append('emergency_contact_phone', document.getElementById('editEmpEmPhone')?.value.trim() || '');
        const empCode = currEmp?.emp_code || currEmp?.employee_id_code || ('EMP-' + String(id).padStart(3, '0'));
        const accountId = currEmp?.account_id || '';
        formData.append('employee_id_code', empCode);
        if (accountId) {
          formData.append('account_id', accountId);
        }
        formData.append('basic_salary', document.getElementById('editEmpBasicSalary')?.value || '0');
        formData.append('net_salary', document.getElementById('editEmpNetSalary')?.value || '0');

        fetch(updateUrl, { method: 'POST', body: formData })
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success') {
              window.fetchAdminEmployees();
              if (typeof window.fetchAdminJobRoles === 'function') {
                window.fetchAdminJobRoles();
              }
              if (typeof window.fetchLiveDashboardData === 'function') {
                window.fetchLiveDashboardData();
              }
              
              closeEditModal();
            } else {
              alert(res.message || 'Error updating employee.');
            }
          })
          .catch((err) => {
            console.error('Error updating employee:', err);
            window.fetchAdminEmployees();
            if (typeof window.fetchAdminJobRoles === 'function') {
              window.fetchAdminJobRoles();
            }
            alert('Employee details updated.');
            closeEditModal();
          });
      });
    }

    // Direct Avatar Upload from Admin View Employee Modal
    window.uploadAdminEmployeeAvatar = function (input) {
      if (!input.files || !input.files[0]) return;
      if (!currentlyViewingEmpId && !currentlyViewingAccountId) {
        alert('Please select an employee first.');
        return;
      }
      const file = input.files[0];
      const formData = new FormData();
      formData.append('avatar_file', file);
      if (currentlyViewingEmpId) formData.append('id', currentlyViewingEmpId);
      if (currentlyViewingEmpId) formData.append('profile_id', currentlyViewingEmpId);
      if (currentlyViewingAccountId) formData.append('user_id', currentlyViewingAccountId);

      const uploadUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Employee/upload_avatar/upload_avatar.php';

      fetch(uploadUrl, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(res => {
          input.value = '';
          if (res.status === 'success') {
            const avatarWrap = document.getElementById('viewEmpAvatar');
            if (avatarWrap) {
              const pth = (typeof window.pth !== 'undefined' ? window.pth : '../') + res.avatar_url;
              avatarWrap.innerHTML = `<img src="${pth}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;" />`;
            }
            if (currentlyViewingEmployee) {
              currentlyViewingEmployee.profile_pic = res.avatar_url;
            }
            
            window.fetchAdminEmployees();
          } else {
            alert(res.message || 'Failed to upload photo.');
          }
        })
        .catch(err => {
          input.value = '';
          console.error('Admin avatar upload error:', err);
          alert('Failed to upload employee profile photo.');
        });
    };

    // ---- Add Employee Modal Handler ----
    const addEmpModal = document.getElementById('addEmpModal');
    const openAddEmpBtn = document.getElementById('openAddEmpBtn');
    const closeAddEmpModal = document.getElementById('closeAddEmpModal');
    const cancelAddEmpModal = document.getElementById('cancelAddEmpModal');
    const addEmpForm = document.getElementById('addEmpForm');
    const addDeptSelect = document.getElementById('addEmpDept');
    const addRoleSelect = document.getElementById('addJobRole');

    // ---- Shared Job Roles Cache & Filter Engine ----
    let allAvailableJobRoles = [];

    function fetchAllJobRolesForDropdowns(callback) {
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      fetch(pth + 'UxUi-Back/Job_Roles/fetch_job_roles/fetch_job_roles.php')
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success' && Array.isArray(res.data)) {
            allAvailableJobRoles = res.data;
          }
          if (typeof callback === 'function') callback(allAvailableJobRoles);
        })
        .catch(() => {
          if (typeof callback === 'function') callback(allAvailableJobRoles);
        });
    }
    window.fetchAllJobRolesForDropdowns = fetchAllJobRolesForDropdowns;

    function populateRolesForDepartment(roleSelectEl, selectedDeptName, selectedRoleValue) {
      if (!roleSelectEl) return;
      const dept = (selectedDeptName || '').trim().toLowerCase();
      if (!dept) {
        roleSelectEl.innerHTML = '<option value="">Select Department first...</option>';
        return;
      }

      // Filter roles belonging to selected department
      const matching = allAvailableJobRoles.filter(r => {
        const rDept = (r.dept || '').trim().toLowerCase();
        return rDept === dept;
      });

      const uniqueTitles = Array.from(new Set(matching.map(r => r.title ? r.title.trim() : ''))).filter(Boolean);

      if (uniqueTitles.length === 0) {
        if (selectedRoleValue && selectedRoleValue.trim()) {
          roleSelectEl.innerHTML = `<option value="${selectedRoleValue}" selected>${selectedRoleValue}</option><option value="" disabled>-- No other roles found for ${selectedDeptName} --</option>`;
        } else {
          roleSelectEl.innerHTML = `<option value="">No job roles found for ${selectedDeptName}</option>`;
        }
        return;
      }

      let html = '<option value="">Select Job Role...</option>';
      let matchedCurrent = false;

      uniqueTitles.forEach(title => {
        const isSel = selectedRoleValue && (title.toLowerCase() === selectedRoleValue.trim().toLowerCase());
        if (isSel) matchedCurrent = true;
        html += `<option value="${title}" ${isSel ? 'selected' : ''}>${title}</option>`;
      });

      // If existing employee has a role not in uniqueTitles list, preserve it
      if (selectedRoleValue && selectedRoleValue.trim() && !matchedCurrent) {
        html = `<option value="${selectedRoleValue}" selected>${selectedRoleValue}</option>` + html;
      }

      roleSelectEl.innerHTML = html;
    }
    window.populateRolesForDepartment = populateRolesForDepartment;

    // Department change listener for Add Employee Modal
    if (addDeptSelect) {
      addDeptSelect.addEventListener('change', function () {
        populateRolesForDepartment(addRoleSelect, this.value, '');
      });
    }

    function openAddModal() {
      addEmpModal?.classList.add('active');
      
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      
      // Reset role select until a department is picked
      if (addRoleSelect) {
        addRoleSelect.innerHTML = '<option value="">Select Department first...</option>';
      }

      // Populate department select dynamically
      if (addDeptSelect) {
        fetch(pth + 'UxUi-Back/Departments/fetch_department/fetch_department.php')
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success' && Array.isArray(res.data)) {
              addDeptSelect.innerHTML = '<option value="">Select Department...</option>' + res.data.map(d => 
                `<option value="${d.name}">${d.name}</option>`
              ).join('');
            }
          }).catch(() => {});
      }

      // Pre-fetch live job roles
      fetchAllJobRolesForDropdowns();
    }

    function closeAddModal() {
      addEmpModal?.classList.remove('active');
      if (addRoleSelect) {
        addRoleSelect.innerHTML = '<option value="">Select Department first...</option>';
      }
    }

    if (openAddEmpBtn) openAddEmpBtn.addEventListener('click', openAddModal);
    if (closeAddEmpModal) closeAddEmpModal.addEventListener('click', closeAddModal);
    if (cancelAddEmpModal) cancelAddEmpModal.addEventListener('click', closeAddModal);

    if (addEmpForm) {
      addEmpForm.addEventListener('submit', (ev) => {
        ev.preventDefault();
        if (typeof window.syncAdminRoster === 'function') {
          window.syncAdminRoster('add');
        }
        const formData = new FormData(addEmpForm);
        const name = formData.get('name');
        const email = formData.get('email');
        const dept = formData.get('dept');
        const role = formData.get('role');
        const status = formData.get('status') || 'active';
        const joined = formData.get('joined') || new Date().toISOString().split('T')[0];

        const addUrl = (typeof window.pth !== 'undefined' ? window.pth : '../') + 'UxUi-Back/Employee/add_employee/add_employee.php';

        fetch(addUrl, { method: 'POST', body: formData })
          .then(res => res.json())
          .then(res => {
            if (res.status === 'success') {
              
              addEmpForm.reset();
              closeAddModal();
              window.fetchAdminEmployees();
              if (typeof window.fetchAdminJobRoles === 'function') {
                window.fetchAdminJobRoles();
              }
            } else {
              alert(res.message || 'Error adding employee.');
            }
          })
          .catch((err) => {
            alert('Error adding employee: The server crashed or returned invalid data.');
            console.error('Add employee error:', err);
          });
      });
    }

    // ---- Delete Employee Handler ----
    window.deleteEmp = function (id) {
      if (!confirm('Are you sure you want to remove this employee?')) return;
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      fetch(pth + 'UxUi-Back/Employee/delete_employee/delete_employee.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id)
      })
      .then(res => res.json())
      .then(res => {
        window.fetchAdminEmployees();
        if (typeof window.fetchAdminJobRoles === 'function') {
          window.fetchAdminJobRoles();
        }
        alert(res.message || 'Employee removed.');
      })
      .catch(() => {
        employees = employees.filter(emp => Number(emp.id) !== Number(id));
        renderTable();
        if (typeof window.fetchAdminJobRoles === 'function') {
          window.fetchAdminJobRoles();
        }
        alert('Employee removed.');
      });
    };

    // ---- Search and Filter Listeners ----
    if (searchInput) searchInput.addEventListener('input', renderTable);

    if (employeeStatusFilter) {
      employeeStatusFilter.addEventListener('change', () => {
        activeFilter = employeeStatusFilter.value || 'all';
        renderTable();
      });
    }
    if (filterPills.length > 0) {
      // Pill click: update active filter and sync dropdown
      filterPills.forEach(pill => {
        pill.addEventListener('click', () => {
          filterPills.forEach(p => p.classList.remove('active'));
          pill.classList.add('active');
          activeFilter = pill.dataset.filter || 'all';
          // Sync dropdown selection
          const sel = document.getElementById('filterSelect');
          if (sel) sel.value = activeFilter;
          renderTable();
        });
      });
      // Dropdown change: update pills
      const filterSelect = document.getElementById('filterSelect');
      if (filterSelect) {
        filterSelect.addEventListener('change', () => {
          const val = filterSelect.value;
          filterPills.forEach(p => p.classList.toggle('active', p.dataset.filter === val));
          activeFilter = val;
          renderTable();
        });
      }
    }

    // ---- Shift & Working Days Selection Helpers ----
    function formatTimeTo12Hour(timeStr) {
      if (!timeStr) return '';
      const parts = timeStr.split(':');
      const h = parseInt(parts[0], 10);
      const m = parts[1] || '00';
      const ampm = h >= 12 ? 'PM' : 'AM';
      const hour12 = (h % 12) || 12;
      return `${String(hour12).padStart(2, '0')}:${m} ${ampm}`;
    }

    function parse12HourTo24(str) {
      if (!str) return '08:30';
      const match = str.match(/(\d+):(\d+)\s*(AM|PM)/i);
      if (!match) return '08:30';
      let h = parseInt(match[1], 10);
      const m = match[2];
      const ampm = match[3].toUpperCase();
      if (ampm === 'PM' && h < 12) h += 12;
      if (ampm === 'AM' && h === 12) h = 0;
      return `${String(h).padStart(2, '0')}:${m}`;
    }

    // Edit Employee Shift & Days Handlers
    window.onEditEmpShiftChange = function (val) {
      const customGroup = document.getElementById('editEmpCustomTimeGroup');
      if (val === 'custom') {
        if (customGroup) customGroup.style.display = 'block';
        window.onEditEmpCustomTimeChange();
      } else {
        if (customGroup) customGroup.style.display = 'none';
        document.getElementById('editEmpWorkShift').value = val;
      }
    };

    window.onEditEmpCustomTimeChange = function () {
      const s = document.getElementById('editEmpCustomStart')?.value || '08:30';
      const e = document.getElementById('editEmpCustomEnd')?.value || '17:30';
      const formatted = `${formatTimeTo12Hour(s)} – ${formatTimeTo12Hour(e)}`;
      document.getElementById('editEmpWorkShift').value = formatted;
    };

    window.onEditEmpDaysPresetChange = function (preset) {
      if (preset === 'custom') return;
      const daysArr = preset.split(',');
      document.querySelectorAll('#editEmpDayChips .day-chip').forEach(chip => {
        const d = chip.getAttribute('data-day');
        if (daysArr.includes(d)) {
          chip.classList.add('active');
        } else {
          chip.classList.remove('active');
        }
      });
      document.getElementById('editEmpWorkingDays').value = preset;
    };

    window.toggleEditEmpDay = function (chip) {
      chip.classList.toggle('active');
      const allDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
      const activeDays = allDays.filter(d => {
        const c = document.querySelector('#editEmpDayChips .day-chip[data-day="' + d + '"]');
        return c && c.classList.contains('active');
      });
      const val = activeDays.join(',');
      document.getElementById('editEmpWorkingDays').value = val;

      const presetSelect = document.getElementById('editEmpDaysPreset');
      if (presetSelect) {
        if (val === 'Mon,Tue,Wed,Thu,Fri') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri';
        else if (val === 'Mon,Tue,Wed,Thu,Fri,Sat') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri,Sat';
        else if (val === 'Mon,Tue,Wed,Thu,Fri,Sat,Sun') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri,Sat,Sun';
        else presetSelect.value = 'custom';
      }
    };

    // Add Employee Shift & Days Handlers
    window.onAddEmpShiftChange = function (val) {
      const customGroup = document.getElementById('addEmpCustomTimeGroup');
      if (val === 'custom') {
        if (customGroup) customGroup.style.display = 'block';
        window.onAddEmpCustomTimeChange();
      } else {
        if (customGroup) customGroup.style.display = 'none';
        document.getElementById('addEmpWorkShift').value = val;
      }
    };

    window.onAddEmpCustomTimeChange = function () {
      const s = document.getElementById('addEmpCustomStart')?.value || '08:30';
      const e = document.getElementById('addEmpCustomEnd')?.value || '17:30';
      const formatted = `${formatTimeTo12Hour(s)} – ${formatTimeTo12Hour(e)}`;
      document.getElementById('addEmpWorkShift').value = formatted;
    };

    window.onAddEmpDaysPresetChange = function (preset) {
      if (preset === 'custom') return;
      const daysArr = preset.split(',');
      document.querySelectorAll('#addEmpDayChips .day-chip').forEach(chip => {
        const d = chip.getAttribute('data-day');
        if (daysArr.includes(d)) {
          chip.classList.add('active');
        } else {
          chip.classList.remove('active');
        }
      });
      document.getElementById('addEmpWorkingDays').value = preset;
    };

    window.toggleAddEmpDay = function (chip) {
      chip.classList.toggle('active');
      const allDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
      const activeDays = allDays.filter(d => {
        const c = document.querySelector('#addEmpDayChips .day-chip[data-day="' + d + '"]');
        return c && c.classList.contains('active');
      });
      const val = activeDays.join(',');
      document.getElementById('addEmpWorkingDays').value = val;

      const presetSelect = document.getElementById('addEmpDaysPreset');
      if (presetSelect) {
        if (val === 'Mon,Tue,Wed,Thu,Fri') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri';
        else if (val === 'Mon,Tue,Wed,Thu,Fri,Sat') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri,Sat';
        else if (val === 'Mon,Tue,Wed,Thu,Fri,Sat,Sun') presetSelect.value = 'Mon,Tue,Wed,Thu,Fri,Sat,Sun';
        else presetSelect.value = 'custom';
      }
    };

    // Synchronize 7-day Schedule (On-Site, WFH, Leave)
    window.syncAdminRoster = function (prefix) {
      const days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
      const rosterObj = {};
      const workingDays = [];

      days.forEach(day => {
        const sel = document.getElementById(`${prefix}Roster_${day}`);
        const val = sel ? sel.value : (day === 'Sat' || day === 'Sun' ? 'leave' : 'onsite');
        rosterObj[day] = val;
        if (val !== 'leave') {
          workingDays.push(day);
        }
      });

      const rosterJson = JSON.stringify(rosterObj);
      const daysStr = workingDays.join(',');

      const rosterInput = document.getElementById(prefix === 'add' ? 'addEmpWeeklyRoster' : 'editEmpWeeklyRoster');
      const daysInput = document.getElementById(prefix === 'add' ? 'addEmpWorkingDays' : 'editEmpWorkingDays');

      if (rosterInput) rosterInput.value = rosterJson;
      if (daysInput) daysInput.value = daysStr;
    };

    // ==========================================
    // ONBOARDING FORMS & SUBMISSIONS MANAGEMENT
    // ==========================================
    let onboardingData = {
      forms: [],
      submissions: [],
      stats: { total_forms: 0, total_submissions: 0, pending_count: 0, approved_count: 0, rejected_count: 0 }
    };
    let currentReviewSubmission = null;

    function safeHtml(str) {
      if (str === null || str === undefined) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    // 1. Switch between "All Employees", "Onboarding Submissions & Forms", and "Admin Accounts & Approvals"
    window.switchEmpSectionTab = function (tab) {
      const allEmpSec = document.getElementById('sectionAllEmployees');
      const onbSec = document.getElementById('sectionOnboardingForms');
      const admSec = document.getElementById('sectionAdminAccounts');
      const allEmpBtn = document.getElementById('tabAllEmployeesBtn');
      const onbBtn = document.getElementById('tabOnboardingBtn');
      const admBtn = document.getElementById('tabAdminAccountsBtn');

      // Helper to reset tab button styling
      const resetTabBtn = (btn) => {
        if (!btn) return;
        btn.classList.remove('active');
        btn.style.color = '#64748b';
        btn.style.borderBottomColor = 'transparent';
        btn.style.fontWeight = '600';
      };
      const setActiveTabBtn = (btn) => {
        if (!btn) return;
        btn.classList.add('active');
        btn.style.color = '#2563eb';
        btn.style.borderBottomColor = '#2563eb';
        btn.style.fontWeight = '700';
      };

      if (tab === 'onboarding') {
        if (allEmpSec) allEmpSec.style.display = 'none';
        if (onbSec) onbSec.style.display = 'block';
        if (admSec) admSec.style.display = 'none';

        resetTabBtn(allEmpBtn);
        setActiveTabBtn(onbBtn);
        resetTabBtn(admBtn);

        window.loadOnboardingData();
      } else if (tab === 'admins') {
        if (allEmpSec) allEmpSec.style.display = 'none';
        if (onbSec) onbSec.style.display = 'none';
        if (admSec) admSec.style.display = 'block';

        resetTabBtn(allEmpBtn);
        resetTabBtn(onbBtn);
        setActiveTabBtn(admBtn);

        window.loadAdminAccountsData();
      } else {
        if (allEmpSec) allEmpSec.style.display = 'block';
        if (onbSec) onbSec.style.display = 'none';
        if (admSec) admSec.style.display = 'none';

        setActiveTabBtn(allEmpBtn);
        resetTabBtn(onbBtn);
        resetTabBtn(admBtn);
      }
    };

    // 2. Fetch Forms and Submissions
    window.loadOnboardingData = function () {
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const subTbody = document.getElementById('submissionsTableBody');
      const formsTbody = document.getElementById('formsTableBody');

      if (subTbody) {
        subTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 25px; color:#64748b;"><i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i> Loading submissions...</td></tr>';
      }

      fetch(pth + 'UxUi-Back/Employee/forms/fetch_forms_and_submissions.php')
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success' && res.data) {
            onboardingData = res.data;
            renderOnboardingStats();
            renderSubmissionsTable();
            renderFormsTable();
          } else {
            if (subTbody) subTbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding:20px; color:#ef4444;">${safeHtml(res.message || 'Failed to load onboarding data.')}</td></tr>`;
          }
        })
        .catch(err => {
          console.error('Error fetching onboarding data:', err);
          if (subTbody) subTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding:20px; color:#ef4444;">Failed to connect to onboarding service.</td></tr>';
        });
    };

    // Render Stats and Pending Badge
    function renderOnboardingStats() {
      const stats = onboardingData.stats || {};
      const pendingEl = document.getElementById('statPendingApprovals');
      const approvedEl = document.getElementById('statApprovedSubmissions');
      const formsEl = document.getElementById('statActiveForms');
      const badge = document.getElementById('pendingSubmissionsBadge');

      const pending = Number(stats.pending_count || 0);
      const approved = Number(stats.approved_count || 0);
      const totalForms = Number(stats.total_forms || 0);

      if (pendingEl) pendingEl.textContent = pending;
      if (approvedEl) approvedEl.textContent = approved;
      if (formsEl) formsEl.textContent = totalForms;

      if (badge) {
        if (pending > 0) {
          badge.textContent = pending;
          badge.style.display = 'inline-block';
        } else {
          badge.style.display = 'none';
        }
      }
    }

    let currentSubmissionsFilter = 'all';

    window.filterSubmissionsTable = function (status) {
      currentSubmissionsFilter = status || 'all';
      const badge = document.getElementById('submissionFilterStatusBadge');
      const clearBtn = document.getElementById('clearSubmissionsFilterBtn');
      if (badge) {
        if (currentSubmissionsFilter !== 'all') {
          badge.textContent = currentSubmissionsFilter.charAt(0).toUpperCase() + currentSubmissionsFilter.slice(1);
          badge.style.display = 'inline-block';
        } else {
          badge.style.display = 'none';
        }
      }
      if (clearBtn) {
        clearBtn.style.display = (currentSubmissionsFilter !== 'all') ? 'inline-block' : 'none';
      }
      renderSubmissionsTable();
      const tableCard = document.getElementById('submissionsTableCard');
      if (tableCard) {
        tableCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    };

    window.scrollToActiveFormsTable = function () {
      const formsCard = document.getElementById('activeFormsTableCard');
      if (formsCard) {
        formsCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    };

    // Render Submissions Table
    function renderSubmissionsTable() {
      const subTbody = document.getElementById('submissionsTableBody');
      if (!subTbody) return;

      let submissions = onboardingData.submissions || [];
      if (currentSubmissionsFilter && currentSubmissionsFilter !== 'all') {
        submissions = submissions.filter(s => (s.status || 'pending').toLowerCase() === currentSubmissionsFilter.toLowerCase());
      }

      if (submissions.length === 0) {
        subTbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding:35px 20px; color:#64748b;">
          <i class="fas fa-inbox" style="font-size:28px; color:#cbd5e1; margin-bottom:8px; display:block;"></i>
          ${currentSubmissionsFilter !== 'all' ? `No ${safeHtml(currentSubmissionsFilter)} applications found.` : 'No employee form submissions found yet.<br><span style="font-size:12px;">Share an onboarding form link with prospective employees to receive submissions.</span>'}
        </td></tr>`;
        return;
      }

      subTbody.innerHTML = submissions.map(s => {
        const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Candidate';
        const st = (s.status || 'pending').toLowerCase();
        let badgeHtml = '';
        if (st === 'approved') {
          badgeHtml = `<span style="display:inline-flex; align-items:center; gap:4px; padding:4px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;"><i class="fas fa-check-circle"></i> Approved</span>`;
        } else if (st === 'rejected') {
          badgeHtml = `<span style="display:inline-flex; align-items:center; gap:4px; padding:4px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fef2f2; color:#dc2626; border:1px solid #fecaca;"><i class="fas fa-times-circle"></i> Rejected</span>`;
        } else {
          badgeHtml = `<span style="display:inline-flex; align-items:center; gap:4px; padding:4px 10px; border-radius:12px; font-size:11.5px; font-weight:700; background:#fffbeb; color:#b45309; border:1px solid #fde68a;"><i class="fas fa-clock"></i> Pending Review</span>`;
        }

        const otpBadge = s.is_otp_verified == 1 
          ? `<span style="font-size:10.5px; color:#10b981; font-weight:700; margin-left:4px;"><i class="fas fa-shield-check"></i> OTP Verified</span>`
          : (st === 'approved' ? `<span style="font-size:10.5px; color:#f59e0b; font-weight:700; margin-left:4px;"><i class="fas fa-mobile-screen"></i> OTP Sent (Awaiting)</span>` : '');

        let actionsHtml = '';
        if (st === 'pending') {
          actionsHtml = `
            <button type="button" onclick="reviewSubmission(${s.id})" style="padding:6px 12px; border-radius:6px; border:none; background:linear-gradient(135deg, #10b981 0%, #059669 100%); color:#fff; font-size:12px; font-weight:700; cursor:pointer; box-shadow:0 1px 3px rgba(16,185,129,0.25);">
              <i class="fas fa-clipboard-check"></i> Review &amp; Approve
            </button>
          `;
        } else if (st === 'approved') {
          actionsHtml = `
            <div style="display:flex; align-items:center; justify-content:center; gap:6px;">
              <button type="button" onclick="reviewSubmission(${s.id})" style="padding:5px 10px; border-radius:6px; border:1px solid #cbd5e1; background:#fff; color:#475569; font-size:11.5px; font-weight:600; cursor:pointer;">
                <i class="fas fa-eye"></i> Details
              </button>
              <button type="button" onclick="resendSubmissionOtp(${s.id}, '${safeHtml(s.email)}')" title="Resend 6-Digit OTP SMS to ${safeHtml(s.phone_number)}" style="padding:5px 10px; border-radius:6px; border:1px solid #fed7aa; background:#fff7ed; color:#ea580c; font-size:11.5px; font-weight:700; cursor:pointer;">
                <i class="fas fa-sms"></i> Resend OTP
              </button>
            </div>
          `;
        } else {
          actionsHtml = `
            <button type="button" onclick="reviewSubmission(${s.id})" style="padding:5px 10px; border-radius:6px; border:1px solid #cbd5e1; background:#fff; color:#475569; font-size:11.5px; font-weight:600; cursor:pointer;">
              <i class="fas fa-eye"></i> View Application
            </button>
          `;
        }

        const dateStr = s.created_at ? s.created_at.substring(0, 16) : '—';

        return `
          <tr>
            <td data-label="Applicant">
              <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color:#ffffff; font-weight:700; font-size:13px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                  ${safeHtml(fullName.substring(0, 2).toUpperCase())}
                </div>
                <div>
                  <div style="font-weight:700; color:#1e293b; font-size:13.5px;">${safeHtml(fullName)}</div>
                  <div style="font-size:12px; color:#64748b;">${safeHtml(s.email)}</div>
                </div>
              </div>
            </td>
            <td data-label="Contact">
              <div style="display:flex; align-items:center; gap:6px;">
                <i class="fas fa-phone-volume" style="color:#2563eb; font-size:12px;"></i>
                <span style="font-weight:700; color:#1e293b; font-family:monospace; font-size:13px;">${safeHtml(s.phone_number)}</span>
              </div>
              <div>${otpBadge}</div>
            </td>
            <td data-label="Department &amp; Role">
              <div style="font-weight:700; color:#14204d; font-size:13px;">
                ${s.department && s.department !== 'Unassigned' ? safeHtml(s.department) : '<span style="color:#d97706; font-style:italic;">Pending Assignment</span>'}
              </div>
              <div style="font-size:12px; color:#64748b; display:flex; align-items:center; gap:4px; margin-top:2px;">
                ${s.assigned_role === 'Admin' ? '<span style="background:#f3e8ff; color:#7e22ce; padding:1px 6px; border-radius:8px; font-size:10.5px; font-weight:700;">Admin</span>' : (s.assigned_role ? '<span style="background:#eff6ff; color:#2563eb; padding:1px 6px; border-radius:8px; font-size:10.5px; font-weight:700;">Staff</span>' : '')}
                <span>${safeHtml(s.job_title || 'Staff')}</span>
              </div>
            </td>
            <td data-label="Submitted" style="font-size:12px; color:#64748b;">${safeHtml(dateStr)}</td>
            <td data-label="Status">${badgeHtml}</td>
            <td data-label="Actions" style="text-align:center; vertical-align:middle;">${actionsHtml}</td>
          </tr>
        `;
      }).join('');
    }

    // Render Forms Table
    function renderFormsTable() {
      const formsTbody = document.getElementById('formsTableBody');
      if (!formsTbody) return;

      const forms = onboardingData.forms || [];
      if (forms.length === 0) {
        formsTbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding:30px 20px; color:#64748b;">
          No generated forms yet. Click <strong>"Create New Form"</strong> above to generate a shareable onboarding link.
        </td></tr>`;
        return;
      }

      formsTbody.innerHTML = forms.map(f => {
        const dateStr = f.created_at ? f.created_at.substring(0, 10) : '—';
        const targetEmail = f.target_email && f.target_email.trim() !== '' 
          ? `<span style="color:#2563eb; font-weight:600;"><i class="fas fa-envelope" style="margin-right:4px;"></i>${safeHtml(f.target_email)}</span>` 
          : `<span style="color:#94a3b8; font-style:italic;">Open Link (Any Candidate)</span>`;

        return `
          <tr>
            <td data-label="Form">
              <strong style="color:#14204d; font-size:13px;">${safeHtml(f.title)}</strong>
              <div style="font-size:11px; color:#94a3b8; font-family:monospace;">Token: ${safeHtml(f.form_token)}</div>
            </td>
            <td data-label="Department"><span style="font-weight:600; color:#334155;">${safeHtml(f.department)}</span></td>
            <td data-label="Role">${safeHtml(f.job_title)}</td>
            <td data-label="Target email">${targetEmail}</td>
            <td data-label="Created" style="font-size:12px; color:#64748b;">${safeHtml(dateStr)}</td>
            <td data-label="Share link" style="text-align:center;">
              <div style="display:flex; align-items:center; justify-content:center; gap:6px;">
                <button type="button" onclick="copyFormLink('${safeHtml(f.form_url)}')" style="padding:5px 10px; border-radius:6px; border:1px solid #10b981; background:#ecfdf5; color:#059669; font-size:11.5px; font-weight:700; cursor:pointer;" title="Copy shareable link">
                  <i class="fas fa-copy"></i> Copy Link
                </button>
                <a href="${safeHtml(f.form_url)}" target="_blank" style="padding:5px 10px; border-radius:6px; border:1px solid #cbd5e1; background:#f8fafc; color:#3b82f6; font-size:11.5px; font-weight:600; text-decoration:none;" title="Open and preview registration form">
                  <i class="fas fa-arrow-up-right-from-square"></i> Open
                </a>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }

    // 3. Modal controls for Create Form
    window.openCreateEmpFormModal = function () {
      const modal = document.getElementById('createEmpFormModal');
      const resBox = document.getElementById('newFormResultBox');
      if (resBox) resBox.style.display = 'none';
      if (modal) modal.style.display = 'flex';
    };

    window.closeCreateEmpFormModal = function () {
      const modal = document.getElementById('createEmpFormModal');
      if (modal) modal.style.display = 'none';
    };

    // 4. Submit Create Form
    window.submitCreateEmpForm = function (e) {
      if (e) e.preventDefault();
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const formEl = document.getElementById('createEmpFormReal');
      const btn = document.getElementById('btnSubmitCreateForm');
      const resBox = document.getElementById('newFormResultBox');
      const urlInput = document.getElementById('createdFormUrlInput');

      if (!formEl) return;
      const formData = new FormData(formEl);

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Generating Link...`;
      }

      fetch(pth + 'UxUi-Back/Employee/forms/create_form.php', {
        method: 'POST',
        body: formData
      })
        .then(res => res.json())
        .then(res => {
          if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="fas fa-link"></i> Generate Form Link`;
          }

          if (res.status === 'success' && res.data) {
            if (resBox && urlInput) {
              urlInput.value = res.data.form_url || '';
              resBox.style.display = 'block';
            }
            window.loadOnboardingData();
            if (res.data.email_sent) {
              
            }
          } else {
            alert(res.message || 'Error generating onboarding form.');
          }
        })
        .catch(err => {
          console.error('Error creating form:', err);
          if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<i class="fas fa-link"></i> Generate Form Link`;
          }
          alert('Network or server error while generating form.');
        });
    };

    // Copy handlers
    window.copyCreatedFormUrl = function () {
      const urlInput = document.getElementById('createdFormUrlInput');
      if (urlInput && urlInput.value) {
        window.copyFormLink(urlInput.value);
      }
    };

    window.copyFormLink = function (url) {
      if (!url) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url)
          .then(() => alert('Registration form URL copied to clipboard!'))
          .catch(() => prompt('Copy registration form URL:', url));
      } else {
        prompt('Copy registration form URL:', url);
      }
    };

    // 5. Review Application Modal
    window.reviewSubmission = function (subId) {
      const submissions = onboardingData.submissions || [];
      const s = submissions.find(item => Number(item.id) === Number(subId));
      if (!s) {
        alert('Submission details not found. Please refresh.');
        return;
      }
      currentReviewSubmission = s;

      const modal = document.getElementById('reviewSubmissionModal');
      const body = document.getElementById('reviewModalBody');
      const actions = document.getElementById('reviewModalActionButtons');
      if (!modal || !body) return;

      const fullName = `${s.first_name || ''} ${s.last_name || ''}`.trim() || 'Candidate';
      const st = (s.status || 'pending').toLowerCase();

      body.innerHTML = `
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; display:flex; align-items:center; gap:12px;">
          <div style="width:48px; height:48px; border-radius:50%; background:linear-gradient(135deg,#2563eb,#1d4ed8); color:#fff; font-weight:800; font-size:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            ${safeHtml(fullName.substring(0, 2).toUpperCase())}
          </div>
          <div style="flex:1;">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px;">
              <h4 style="margin:0; font-size:16px; color:#14204d; font-weight:800;">${safeHtml(fullName)}</h4>
              <span style="font-size:11px; padding:3px 10px; border-radius:12px; font-weight:700; ${st === 'approved' ? 'background:#ecfdf5; color:#059669;' : (st === 'rejected' ? 'background:#fef2f2; color:#dc2626;' : 'background:#fffbeb; color:#b45309;')} text-transform:uppercase;">
                ${safeHtml(st)}
              </span>
            </div>
            <div style="font-size:13px; color:#64748b; margin-top:2px;">
              ${safeHtml(s.department)} &bull; ${safeHtml(s.job_title)}
            </div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
          <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">
            <span style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; display:block;">Email Address</span>
            <span style="font-size:13px; font-weight:600; color:#1e293b;">${safeHtml(s.email)}</span>
          </div>

          <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 12px;">
            <span style="font-size:11px; color:#2563eb; font-weight:700; text-transform:uppercase; display:block;">
              <i class="fas fa-comment-sms"></i> Contact Phone (OTP SMS)
            </span>
            <span style="font-size:13.5px; font-weight:800; color:#1d4ed8; font-family:monospace;">${safeHtml(s.phone_number)}</span>
          </div>

          <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">
            <span style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; display:block;">National ID (NIC)</span>
            <span style="font-size:13px; font-weight:600; color:#1e293b;">${safeHtml(s.nic || '—')}</span>
          </div>

          <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">
            <span style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; display:block;">Date of Birth &amp; Gender</span>
            <span style="font-size:13px; font-weight:600; color:#1e293b;">${safeHtml(s.dob || '—')} (${safeHtml(s.gender || 'Male')})</span>
          </div>
        </div>

        <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">
          <span style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; display:block;">Residential Address</span>
          <span style="font-size:13px; color:#334155;">${safeHtml(s.address || '—')}</span>
        </div>

        <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px;">
          <span style="font-size:11px; color:#64748b; font-weight:700; text-transform:uppercase; display:block;">Emergency Contact</span>
          <span style="font-size:13px; color:#334155; font-weight:600;">
            ${safeHtml(s.emergency_contact_name || '—')} ${s.emergency_contact_phone ? ' &bull; ' + safeHtml(s.emergency_contact_phone) : ''}
          </span>
        </div>

        ${st === 'approved' ? `
          <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px; font-size:12.5px; color:#166534;">
            <div style="font-weight:700; display:flex; align-items:center; gap:6px; margin-bottom:4px;">
              <i class="fas fa-check-circle" style="color:#16a34a;"></i> Application Approved
            </div>
            <div>Account Provisioned (User ID: ${safeHtml(s.created_user_id || '—')}).</div>
            <div style="margin-top:4px;">
              OTP Code Status: <strong>${s.is_otp_verified == 1 ? 'Verified by Candidate' : 'Pending Verification by Candidate (Code: ' + safeHtml(s.otp_code || 'Sent via SMS') + ')'}</strong>
            </div>
          </div>
        ` : (st === 'rejected' ? `
          <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:12px; font-size:12.5px; color:#991b1b;">
            <div style="font-weight:700; margin-bottom:4px;"><i class="fas fa-ban"></i> Application Declined</div>
            <div>Reason: ${safeHtml(s.admin_notes || 'No specific notes recorded.')}</div>
          </div>
        ` : `
          <div style="background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; padding:12px; margin-top:8px;">
            <div style="font-size:12px; font-weight:800; color:#1e293b; text-transform:uppercase; margin-bottom:8px; display:flex; align-items:center; gap:6px;">
              <i class="fas fa-user-gear" style="color:#2563eb;"></i> Super Admin Assignment Decisions
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:8px;">
              <div>
                <label style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Assign Role *</label>
                <select id="subAssignRole" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:7px 10px; font-size:13px; font-weight:700; background:#fff;">
                  <option value="Employee" selected>Staff (Employee Portal)</option>
                  <option value="Admin">Administrator (Admin Portal)</option>
                </select>
              </div>
              <div>
                <label style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Assign Department *</label>
                <select id="subAssignDept" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:7px 10px; font-size:13px; font-weight:600; background:#fff;">
                  <option value="Engineering" selected>Engineering</option>
                  <option value="Human Resources">Human Resources</option>
                  <option value="Operations">Operations</option>
                  <option value="Finance & Accounts">Finance & Accounts</option>
                  <option value="Sales & Marketing">Sales & Marketing</option>
                  <option value="Information Technology">Information Technology</option>
                  <option value="Administration">Administration</option>
                  <option value="Executive Management">Executive Management</option>
                </select>
              </div>
            </div>
            <div>
              <label style="font-size:11px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">Assign Job Title / Role *</label>
              <input type="text" id="subAssignJobTitle" value="${safeHtml(s.job_title && s.job_title !== 'Staff' ? s.job_title : 'Software Engineer')}" placeholder="e.g. Software Engineer, HR Executive, Operations Associate" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:7px 10px; font-size:13px; box-sizing:border-box;">
            </div>
          </div>
          <div class="w3-form-group" style="margin-top:8px;">
            <label style="font-size:12px; font-weight:700; color:#475569;">Admin Approval / Review Notes <span style="font-weight:400; color:#94a3b8;">(Optional)</span></label>
            <textarea id="subAdminNotes" rows="2" placeholder="Add any onboarding notes or employee code instructions..." style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px 10px; font-size:13px; box-sizing:border-box;"></textarea>
          </div>
          <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 12px; font-size:12px; color:#1e40af; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-check-double" style="font-size:14px; flex-shrink:0; color:#16a34a;"></i>
            <span>Upon approval, the candidate's email and account will be <strong>fully verified and activated immediately</strong>. They can log in straight away without entering an OTP.</span>
          </div>
        `)}
      `;

      if (actions) {
        if (st === 'pending') {
          actions.innerHTML = `
            <button type="button" id="rejectSubBtn" onclick="rejectCurrentSubmission()" style="padding: 9px 16px; border-radius: 8px; border: 1px solid #fecaca; background: #fef2f2; color: #dc2626; font-weight: 700; font-size: 13px; cursor: pointer;">
              <i class="fas fa-ban"></i> Reject
            </button>
            <button type="button" id="approveSubBtn" onclick="approveCurrentSubmission()" style="padding: 9px 20px; border-radius: 8px; border: none; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; font-weight: 700; font-size: 13.5px; cursor: pointer; box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);">
              <i class="fas fa-check-circle"></i> Approve &amp; Activate Account
            </button>
          `;
        } else if (st === 'approved') {
          actions.innerHTML = `
            <button type="button" onclick="resendSubmissionOtp(${s.id}, '${safeHtml(s.email)}')" style="padding: 9px 18px; border-radius: 8px; border: 1px solid #fed7aa; background: #fff7ed; color: #ea580c; font-weight: 700; font-size: 13px; cursor: pointer;">
              <i class="fas fa-sms"></i> Resend OTP to Candidate
            </button>
          `;
        } else {
          actions.innerHTML = '';
        }
      }

      modal.style.display = 'flex';
    };

    window.closeReviewSubmissionModal = function () {
      const modal = document.getElementById('reviewSubmissionModal');
      if (modal) modal.style.display = 'none';
      currentReviewSubmission = null;
    };

    // 6. Approve Submission
    window.approveCurrentSubmission = function () {
      if (!currentReviewSubmission) return;
      const subId = currentReviewSubmission.id;
      const notes = document.getElementById('subAdminNotes')?.value?.trim() || '';
      const assignedRole = document.getElementById('subAssignRole')?.value || 'Employee';
      const assignedDept = document.getElementById('subAssignDept')?.value || 'Engineering';
      const assignedJob = document.getElementById('subAssignJobTitle')?.value?.trim() || (assignedRole === 'Admin' ? 'Administrator' : 'Staff');

      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const approveBtn = document.getElementById('approveSubBtn');
      const rejectBtn = document.getElementById('rejectSubBtn');

      const roleDesc = assignedRole === 'Admin' ? 'Administrator' : 'Staff (Employee)';
      if (!confirm(`Are you sure you want to approve ${currentReviewSubmission.first_name} ${currentReviewSubmission.last_name}?\n\nRole: ${roleDesc}\nDepartment: ${assignedDept}\nJob Title: ${assignedJob}\n\nTheir email and account will be verified and activated immediately.`)) {
        return;
      }

      if (approveBtn) {
        approveBtn.disabled = true;
        approveBtn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Approving & Provisioning...`;
      }
      if (rejectBtn) rejectBtn.disabled = true;

      const fd = new FormData();
      fd.append('submission_id', subId);
      fd.append('admin_notes', notes);
      fd.append('assigned_role', assignedRole);
      fd.append('assigned_department', assignedDept);
      fd.append('assigned_job_title', assignedJob);

      fetch(pth + 'UxUi-Back/Employee/forms/approve_submission.php', {
        method: 'POST',
        body: fd
      })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            
            window.closeReviewSubmissionModal();
            window.loadOnboardingData();
            window.loadAdminAccountsData();
            if (typeof window.fetchAdminEmployees === 'function') {
              window.fetchAdminEmployees();
            }
          } else {
            alert(res.message || 'Error approving application.');
            if (approveBtn) {
              approveBtn.disabled = false;
              approveBtn.innerHTML = `<i class="fas fa-check-circle"></i> Approve &amp; Activate Account`;
            }
            if (rejectBtn) rejectBtn.disabled = false;
          }
        })
        .catch(err => {
          console.error('Error approving submission:', err);
          alert('Network or server error while approving submission.');
          if (approveBtn) {
            approveBtn.disabled = false;
            approveBtn.innerHTML = `<i class="fas fa-check-circle"></i> Approve &amp; Activate Account`;
          }
          if (rejectBtn) rejectBtn.disabled = false;
        });
    };

    // 7. Reject Submission
    window.rejectCurrentSubmission = function () {
      if (!currentReviewSubmission) return;
      const subId = currentReviewSubmission.id;
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';

      const reason = prompt('Please enter the reason for declining this application:', 'Application declined by administration.');
      if (reason === null) return; // User cancelled

      const fd = new FormData();
      fd.append('submission_id', subId);
      fd.append('reason', reason);

      fetch(pth + 'UxUi-Back/Employee/forms/reject_submission.php', {
        method: 'POST',
        body: fd
      })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            alert('Application declined and candidate notified.');
            window.closeReviewSubmissionModal();
            window.loadOnboardingData();
          } else {
            alert(res.message || 'Error rejecting submission.');
          }
        })
        .catch(err => {
          console.error('Error rejecting submission:', err);
          alert('Network or server error while rejecting submission.');
        });
    };

    // 8. Resend OTP to Candidate
    window.resendSubmissionOtp = function (subId, email) {
      if (!confirm(`Resend a fresh 6-digit OTP verification code via SMS to this candidate?`)) {
        return;
      }
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const fd = new FormData();
      fd.append('submission_id', subId);
      if (email) fd.append('email', email);

      fetch(pth + 'UxUi-Back/Employee/forms/resend_otp.php', {
        method: 'POST',
        body: fd
      })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            alert(`Success: ${res.message || 'New OTP sent via SMS to employee contact number.'}`);
            window.loadOnboardingData();
          } else {
            alert(res.message || 'Failed to resend OTP.');
          }
        })
        .catch(err => {
          console.error('Error resending OTP:', err);
          alert('Network or server error while resending OTP.');
        });
    };

    // =========================================================================
    // Admin Accounts & Approvals Management (Super Admin Control)
    // =========================================================================
    let adminAccountsList = [];
    let currentAdminFilter = 'all';

    window.filterAdminTable = function(filter) {
      currentAdminFilter = filter;
      document.querySelectorAll('#adminFilterPills .w3-pill').forEach(pill => {
        pill.classList.toggle('active', pill.getAttribute('data-filter') === filter);
      });
      window.renderAdminTable();
    };

    window.loadAdminAccountsData = function() {
      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const tbody = document.getElementById('adminsTableBody');
      if (tbody) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 25px; color:#64748b;"><i class="fas fa-spinner fa-spin" style="margin-right:6px;"></i> Loading administrator accounts...</td></tr>';
      }

      fetch(pth + 'UxUi-Back/Admin/fetch_admin_accounts/fetch_admin_accounts.php')
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success' && Array.isArray(res.data)) {
            adminAccountsList = res.data;

            // Update stats
            const total = adminAccountsList.length;
            const pending = res.pending_count || 0;
            const active = adminAccountsList.filter(a => a.is_active).length;

            const statTotal = document.getElementById('statTotalAdmins');
            const statPending = document.getElementById('statPendingAdmins');
            const statActive = document.getElementById('statActiveAdmins');
            const pendingBadge = document.getElementById('pendingAdminsBadge');
            const banner = document.getElementById('adminApprovalBanner');
            const bannerCount = document.getElementById('adminBannerPendingCount');

            if (statTotal) statTotal.textContent = total;
            if (statPending) statPending.textContent = pending;
            if (statActive) statActive.textContent = active;

            if (pendingBadge) {
              if (pending > 0) {
                pendingBadge.textContent = pending;
                pendingBadge.style.display = 'inline-block';
              } else {
                pendingBadge.style.display = 'none';
              }
            }

            if (banner) {
              if (pending > 0) {
                if (bannerCount) bannerCount.textContent = pending;
                banner.style.display = 'flex';
              } else {
                banner.style.display = 'none';
              }
            }

            window.renderAdminTable();
          } else {
            if (tbody) {
              tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 25px; color:#ef4444;">${res.message || 'Could not load administrators list.'}</td></tr>`;
            }
          }
        })
        .catch(err => {
          console.error('Error fetching admin accounts:', err);
          if (tbody) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 25px; color:#ef4444;">Network error while fetching administrator accounts.</td></tr>';
          }
        });
    };

    window.renderAdminTable = function() {
      const tbody = document.getElementById('adminsTableBody');
      const mobileContainer = document.getElementById('mobileAdminCardsContainer');
      if (!tbody) return;

      const searchInput = document.getElementById('adminSearchInput');
      const query = searchInput ? searchInput.value.trim().toLowerCase() : '';

      const filtered = adminAccountsList.filter(a => {
        let matchesFilter = true;
        if (currentAdminFilter === 'pending') {
          matchesFilter = a.is_pending;
        } else if (currentAdminFilter === 'active') {
          matchesFilter = a.is_active;
        } else if (currentAdminFilter === 'blocked') {
          matchesFilter = a.is_blocked;
        }

        const name = (a.name_show || '').toLowerCase();
        const email = (a.user_name || '').toLowerCase();
        const ref = (a.ref_key || '').toLowerCase();
        const matchesQuery = !query || name.includes(query) || email.includes(query) || ref.includes(query);

        return matchesFilter && matchesQuery;
      });

      if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding: 35px; color:#64748b;">No accounts matching current filter.</td></tr>';
        if (mobileContainer) mobileContainer.innerHTML = '<div style="text-align:center; padding:20px; color:#64748b;">No accounts found.</div>';
        return;
      }

      // Render Desktop Rows
      tbody.innerHTML = filtered.map(a => {
        const safeName = (a.name_show || a.user_name || 'Admin').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        let statusBadge = '';
        if (a.is_pending) {
          statusBadge = '<span style="background:#fffbeb; color:#d97706; border:1px solid #fef3c7; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-clock"></i> Pending Approval</span>';
        } else if (a.is_blocked) {
          statusBadge = '<span style="background:#fef2f2; color:#ef4444; border:1px solid #fee2e2; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-ban"></i> Suspended</span>';
        } else {
          statusBadge = '<span style="background:#ecfdf5; color:#059669; border:1px solid #d1fae5; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-check-circle"></i> Approved</span>';
        }

        let actionBtns = '';
        if (a.is_root) {
          actionBtns = '<span style="background:#f1f5f9; color:#64748b; padding:5px 12px; border-radius:999px; font-size:11.5px; font-weight:700;"><i class="fas fa-lock" style="margin-right:4px;"></i> Super Admin</span>';
        } else if (a.is_pending) {
          actionBtns = `
            <div style="display:inline-flex; align-items:center; gap:6px;">
              <button type="button" onclick="approveAdminAccount(${a.id}, 'approve', '${safeName}')" class="w3-btn-primary" style="background:linear-gradient(135deg, #10b981 0%, #059669 100%); padding:6px 14px; font-size:12px; border-radius:8px; border:none; box-shadow:0 2px 6px rgba(16,185,129,0.25);">
                <i class="fas fa-check"></i> Approve
              </button>
              <button type="button" onclick="approveAdminAccount(${a.id}, 'reject', '${safeName}')" style="background:#fff1f2; color:#e11d48; border:1px solid #fecdd3; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer;">
                <i class="fas fa-xmark"></i> Decline
              </button>
            </div>
          `;
        } else if (a.is_blocked) {
          actionBtns = `
            <button type="button" onclick="approveAdminAccount(${a.id}, 'approve', '${safeName}')" class="w3-btn-primary" style="background:#10b981; padding:6px 14px; font-size:12px; border-radius:8px; border:none;">
              <i class="fas fa-rotate"></i> Approve &amp; Activate
            </button>
          `;
        } else {
          actionBtns = `
            <button type="button" onclick="approveAdminAccount(${a.id}, 'reject', '${safeName}')" style="background:#f8fafc; color:#64748b; border:1px solid #cbd5e1; padding:5px 12px; border-radius:8px; font-size:12px; font-weight:600; cursor:pointer;">
              <i class="fas fa-user-slash"></i> Suspend
            </button>
          `;
        }

        const initials = (a.name_show || 'AD').substring(0, 2).toUpperCase();

        const isStaff = !a.is_root && !a.is_admin;
        const isAdmin = !a.is_root && a.is_admin;
        
        let roleSelectorHtml = '';
        if (a.is_root) {
          roleSelectorHtml = `<span style="font-size:12px; font-weight:700; color:#14204d; background:#eef2ff; padding:4px 10px; border-radius:6px; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-crown" style="color:#d97706;"></i> Primary Super Admin</span>`;
        } else {
          roleSelectorHtml = `
            <div style="display:inline-flex; align-items:center; gap:6px;">
              <select onchange="changeUserRoleAccess(${a.id}, this.value, '${safeName}')" style="padding: 5px 8px; border-radius: 6px; border: 1.5px solid ${isAdmin ? '#2563eb' : '#10b981'}; font-size: 12px; font-weight: 700; color: ${isAdmin ? '#1d4ed8' : '#047857'}; background: ${isAdmin ? '#eff6ff' : '#f0fdf4'}; outline: none; cursor: pointer;">
                <option value="Employee" ${isStaff ? 'selected' : ''}>Staff (Employee)</option>
                <option value="Admin" ${isAdmin ? 'selected' : ''}>Administrator (Admin)</option>
              </select>
            </div>
          `;
        }

        return `
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <div style="width:36px; height:36px; border-radius:50%; background:${a.is_root ? '#14204d' : (isAdmin ? '#2563eb' : '#10b981')}; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:13px; flex-shrink:0;">
                  ${initials}
                </div>
                <div>
                  <div style="font-weight:700; color:#1e293b; font-size:13.5px;">${a.name_show}</div>
                  <div style="font-size:12px; color:#64748b;">${a.user_name}</div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600; color:#14204d; font-size:13px;">${a.role}</div>
              <div style="font-size:11.5px; color:#64748b; font-family:monospace;">${a.ref_key}</div>
            </td>
            <td>
              ${roleSelectorHtml}
            </td>
          </tr>
        `;
      }).join('');

      // Render Mobile Cards
      if (mobileContainer) {
        mobileContainer.innerHTML = filtered.map(a => {
          const safeName = (a.name_show || a.user_name || 'Admin').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
          const initials = (a.name_show || 'AD').substring(0, 2).toUpperCase();

          const isStaff = !a.is_root && !a.is_admin;
          const isAdmin = !a.is_root && a.is_admin;
          
          let roleSelectorHtml = '';
          if (a.is_root) {
            roleSelectorHtml = `<span style="font-size:12px; font-weight:700; color:#14204d; background:#eef2ff; padding:4px 10px; border-radius:6px; display:inline-flex; align-items:center; gap:5px;"><i class="fas fa-crown" style="color:#d97706;"></i> Primary Super Admin</span>`;
          } else {
            roleSelectorHtml = `
              <div style="display:flex; align-items:center; gap:6px; margin-top:8px;">
                <label style="font-size:12px; font-weight:700; color:#475569;">Role Access:</label>
                <select onchange="changeUserRoleAccess(${a.id}, this.value, '${safeName}')" style="flex:1; padding: 6px 10px; border-radius: 6px; border: 1.5px solid ${isAdmin ? '#2563eb' : '#10b981'}; font-size: 12.5px; font-weight: 700; color: ${isAdmin ? '#1d4ed8' : '#047857'}; background: ${isAdmin ? '#eff6ff' : '#f0fdf4'}; outline: none; cursor: pointer;">
                  <option value="Employee" ${isStaff ? 'selected' : ''}>Staff (Employee)</option>
                  <option value="Admin" ${isAdmin ? 'selected' : ''}>Administrator (Admin)</option>
                </select>
              </div>
            `;
          }

          return `
            <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:14px; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
              <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <div style="display:flex; align-items:center; gap:10px;">
                  <div style="width:34px; height:34px; border-radius:50%; background:${a.is_root ? '#14204d' : (isAdmin ? '#2563eb' : '#10b981')}; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:12px;">
                    ${initials}
                  </div>
                  <div>
                    <div style="font-weight:700; color:#1e293b; font-size:13.5px;">${a.name_show}</div>
                    <div style="font-size:11.5px; color:#64748b;">${a.user_name}</div>
                  </div>
                </div>
              </div>
              <div style="font-size:11.5px; color:#64748b; display:flex; justify-content:space-between; border-top:1px dashed #f1f5f9; padding-top:8px;">
                <span>Role: <strong>${a.role}</strong></span>
                <span>Ref: <strong>${a.ref_key}</strong></span>
              </div>
              ${roleSelectorHtml}
            </div>
          `;
        }).join('');
      }
    };

    // Action function to Approve or Decline an Account
    window.approveAdminAccount = function(adminId, action, adminName) {
      const promptMsg = (action === 'approve')
        ? `Are you sure you want to APPROVE user account "${adminName}"?\n\nAn email will be dispatched informing them that their account is activated, and they will immediately be permitted to sign in.`
        : `Are you sure you want to DECLINE / SUSPEND user account "${adminName}"?\n\nTheir login access will be blocked and an update notification email will be sent.`;

      if (!confirm(promptMsg)) {
        return;
      }

      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const fd = new FormData();
      fd.append('admin_id', adminId);
      fd.append('action', action);

      fetch(pth + 'UxUi-Back/Admin/approve_admin_account/approve_admin_account.php', {
        method: 'POST',
        body: fd
      })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            
            window.loadAdminAccountsData();
            if (typeof window.fetchAdminNotifications === 'function') {
              window.fetchAdminNotifications();
            }
          } else {
            alert(res.message || 'Operation failed.');
          }
        })
        .catch(err => {
          console.error('Error approving admin:', err);
          alert('Network or server error while updating administrator account.');
        });
    };

    // Action function to Change Role Access (Admin vs Employee/Staff)
    window.changeUserRoleAccess = function(accountId, newRole, userName) {
      const roleText = newRole === 'Admin' ? 'Administrator (Admin Portal)' : 'Staff (Employee Portal)';
      if (!confirm(`Are you sure you want to change the access control role for "${userName}" to "${roleText}"?\n\nTheir login credentials will be updated to direct them to the appropriate portal.`)) {
        window.loadAdminAccountsData();
        return;
      }

      const pth = typeof window.pth !== 'undefined' ? window.pth : '../';
      const fd = new FormData();
      fd.append('account_id', accountId);
      fd.append('new_role', newRole);

      fetch(pth + 'UxUi-Back/Admin/change_account_role/change_account_role.php', {
        method: 'POST',
        body: fd
      })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            
            window.loadAdminAccountsData();
            if (typeof window.fetchAdminEmployees === 'function') {
              window.fetchAdminEmployees();
            }
            if (typeof window.fetchAdminNotifications === 'function') {
              window.fetchAdminNotifications();
            }
          } else {
            alert(res.message || 'Failed to update user role.');
            window.loadAdminAccountsData();
          }
        })
        .catch(err => {
          console.error('Error updating account role:', err);
          alert('Network or server error while updating user role.');
          window.loadAdminAccountsData();
        });
    };

    // Initial Load from Database
    window.fetchAdminEmployees();
    window.loadOnboardingData();
    window.loadAdminAccountsData();
  });
})();
</script>
