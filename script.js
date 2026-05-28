function togglePassword() {
    var password = document.getElementById("password");
    if (!password) return;
    password.type = password.type === "password" ? "text" : "password";
}

function showStudentLogin() {
    const studentForm = document.getElementById("studentForm");
    const adminForm = document.getElementById("adminForm");
    const studentTab = document.getElementById("studentTab");
    const adminTab = document.getElementById("adminTab");
    const title = document.getElementById("formTitle");
    const subtitle = document.getElementById("formSubtitle");

    if (studentForm) studentForm.style.display = "block";
    if (adminForm) adminForm.style.display = "none";
    if (studentTab) studentTab.classList.add("active");
    if (adminTab) adminTab.classList.remove("active");
    if (title) title.innerText = "Student Login";
    if (subtitle) subtitle.innerText = "Access your campus dashboard";
}

function showAdminLogin() {
    const studentForm = document.getElementById("studentForm");
    const adminForm = document.getElementById("adminForm");
    const studentTab = document.getElementById("studentTab");
    const adminTab = document.getElementById("adminTab");
    const title = document.getElementById("formTitle");
    const subtitle = document.getElementById("formSubtitle");

    if (studentForm) studentForm.style.display = "none";
    if (adminForm) adminForm.style.display = "block";
    if (studentTab) studentTab.classList.remove("active");
    if (adminTab) adminTab.classList.add("active");
    if (title) title.innerText = "Admin Login";
    if (subtitle) subtitle.innerText = "Manage campus complaints";
}

async function postForm(url, form) {
    const response = await fetch(url, {
        method: "POST",
        body: new FormData(form),
        credentials: "same-origin"
    });
    const data = await response.json();

    if (!response.ok || !data.success) {
        throw new Error(data.message || "Something went wrong.");
    }

    return data;
}

function showMessage(message) {
    alert(message);
}

function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[char]);
}

function statusClass(status) {
    if (status === "Resolved") return "resolved";
    if (status === "In Progress") return "progress";
    return "pending";
}

function formatDate(value) {
    if (!value) return "";
    return new Date(value.replace(" ", "T")).toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric"
    });
}

function titleCase(value) {
    return String(value || "").replace(/\b\w/g, char => char.toUpperCase());
}

async function registerUser() {
    const form = document.querySelector("form");

    try {
        const data = await postForm("php/signup.php", form);
        window.location.href = data.redirect || "dashboard.html";
    } catch (error) {
        showMessage(error.message);
    }

    return false;
}

async function loginUser() {
    const form = document.querySelector("#studentForm form");

    try {
        const data = await postForm("php/login.php", form);
        window.location.href = data.redirect || "dashboard.html";
    } catch (error) {
        showMessage(error.message);
    }

    return false;
}

async function adminLogin() {
    const form = document.querySelector("#adminForm form");

    try {
        const data = await postForm("php/admin_login.php", form);
        window.location.href = data.redirect || "admin_dashboard.html";
    } catch (error) {
        showMessage(error.message);
    }

    return false;
}

async function logout() {
    try {
        await fetch("php/logout.php", { credentials: "same-origin" });
    } finally {
        window.location.href = "login.html";
    }
}

async function showUser() {
    const welcomeElement = document.getElementById("welcome");

    try {
        const response = await fetch("php/get_user.php", { credentials: "same-origin" });
        const data = await response.json();

        if (!response.ok || !data.success) {
            window.location.href = "login.html";
            return;
        }

        if (welcomeElement) {
            welcomeElement.innerText = "Welcome " + data.user.name;
        }
    } catch (error) {
        if (welcomeElement) {
            welcomeElement.innerText = "Welcome Back";
        }
    }
}

async function submitIssue() {
    const form = document.querySelector("form");

    try {
        const data = await postForm("php/report_issue.php", form);
        showMessage(data.message || "Issue reported successfully.");
        window.location.href = data.redirect || "dashboard.html";
    } catch (error) {
        if (error.message === "Please log in first.") {
            window.location.href = "login.html";
            return false;
        }
        showMessage(error.message);
    }

    return false;
}

async function loadStudentDashboard() {
    const statValues = document.querySelectorAll(".stat-info h2");
    const tbody = document.querySelector(".table-container tbody");
    if (!tbody) return;

    await showUser();

    try {
        const response = await fetch("php/get_issues.php", { credentials: "same-origin" });
        const data = await response.json();

        if (!response.ok || !data.success) {
            window.location.href = "login.html";
            return;
        }

        const stats = data.stats || {};
        [stats.total, stats.pending, stats.progress, stats.resolved].forEach((value, index) => {
            if (statValues[index]) statValues[index].innerText = value || 0;
        });

        if (!data.issues.length) {
            tbody.innerHTML = '<tr><td colspan="4" style="color:var(--text-dim);text-align:center;">No issues reported yet.</td></tr>';
            return;
        }

        tbody.innerHTML = data.issues.map(issue => `
            <tr>
                <td>${escapeHtml(titleCase(issue.location))}</td>
                <td>${escapeHtml(issue.category)}</td>
                <td><span class="status ${statusClass(issue.status)}">${escapeHtml(issue.status)}</span></td>
                <td style="color:var(--text-dim)">${formatDate(issue.created_at)}</td>
            </tr>
        `).join("");
    } catch (error) {
        showMessage("Could not load dashboard data.");
    }
}

async function loadAdminDashboard() {
    const statValues = document.querySelectorAll(".cards .card p");
    const tbody = document.querySelector(".table-wrap tbody");
    const search = document.querySelector(".search-wrap input");
    if (!tbody) return;

    let issues = [];

    async function render(filterText) {
        const filtered = issues.filter(issue => {
            const haystack = `${issue.location} ${issue.category} ${issue.status} ${issue.user_name} ${issue.user_email}`.toLowerCase();
            return haystack.includes((filterText || "").toLowerCase());
        });

        if (!filtered.length) {
            tbody.innerHTML = '<tr><td colspan="5" style="color:var(--text-dim);text-align:center;">No complaints found.</td></tr>';
            return;
        }

        tbody.innerHTML = filtered.map(issue => `
            <tr data-id="${issue.id}">
                <td>${escapeHtml(titleCase(issue.location))}</td>
                <td>${escapeHtml(issue.category)}<br><small style="color:var(--text-dim)">${escapeHtml(issue.user_name)}</small></td>
                <td><span class="status ${statusClass(issue.status)}">${escapeHtml(issue.status)}</span></td>
                <td>${escapeHtml(assignedTeam(issue.category))}</td>
                <td>
                    <select class="action-btn" onchange="updateIssueStatus(${issue.id}, this.value)">
                        <option value="Pending" ${issue.status === "Pending" ? "selected" : ""}>Pending</option>
                        <option value="In Progress" ${issue.status === "In Progress" ? "selected" : ""}>In Progress</option>
                        <option value="Resolved" ${issue.status === "Resolved" ? "selected" : ""}>Resolved</option>
                    </select>
                </td>
            </tr>
        `).join("");
    }

    try {
        const userResponse = await fetch("php/get_user.php", { credentials: "same-origin" });
        const userData = await userResponse.json();
        if (!userResponse.ok || userData.user.role !== "admin") {
            window.location.href = "login.html";
            return;
        }

        const response = await fetch("php/get_issues.php", { credentials: "same-origin" });
        const data = await response.json();

        if (!response.ok || !data.success) {
            window.location.href = "login.html";
            return;
        }

        issues = data.issues || [];
        const stats = data.stats || {};
        [stats.total, stats.pending, stats.progress, stats.resolved].forEach((value, index) => {
            if (statValues[index]) statValues[index].innerText = value || 0;
        });

        await render("");
        if (search) search.addEventListener("input", event => render(event.target.value));
    } catch (error) {
        showMessage("Could not load admin dashboard data.");
    }
}

function assignedTeam(category) {
    const teams = {
        Cleaning: "Maintenance Team",
        Electricity: "Electrical Team",
        Water: "Plumbing Team",
        Maintenance: "Maintenance Team",
        "IT / Technical": "IT Support",
        Safety: "Security Team"
    };
    return teams[category] || "Campus Support";
}

async function updateIssueStatus(issueId, status) {
    try {
        const response = await fetch("php/update_issue.php", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: issueId, status })
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Could not update status.");
        }

        showStatusUpdate(status);
        loadAdminDashboard();
    } catch (error) {
        showMessage(error.message);
    }
}

function setPending(button) {
    updateLegacyStatus(button, "Pending", "pending");
}

function setProgress(button) {
    updateLegacyStatus(button, "In Progress", "progress");
}

function setResolved(button) {
    updateLegacyStatus(button, "Resolved", "resolved");
}

function updateLegacyStatus(button, statusText, className) {
    const row = button.closest("tr");
    const statusCell = row ? row.querySelector("td:nth-child(3)") : null;
    if (!statusCell) return;
    statusCell.innerHTML = `<span class="status ${className}">${statusText}</span>`;
    showStatusUpdate(statusText);
}

function showStatusUpdate(status) {
    const notification = document.createElement("div");
    notification.textContent = `Status updated to ${status}`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #22c55e;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        z-index: 1000;
    `;

    document.body.appendChild(notification);
    setTimeout(() => notification.remove(), 2000);
}
