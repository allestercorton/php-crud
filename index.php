<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Simple CRUD with Login</title>
    <link rel="stylesheet" href="styles/home.css">
</head>
<body>

<?php if (!isset($_SESSION['user_id'])): ?>
    <h2>Login</h2>
    <form id="loginForm" novalidate>
        <label for="username" class="sr-only">Username</label><br>
        <input 
            type="text" 
            id="username" 
            name="username" 
            placeholder="Username" 
            required 
            autocomplete="username"><br>
        <label for="password" class="sr-only">Password</label><br>
        <input 
            type="password" 
            id="password" 
            name="password" 
            placeholder="Password" 
            required 
            autocomplete="current-password"><br>
        <button type="submit">Login</button>
    </form>

    <p id="loginMsg"></p>

    <script>
    document.getElementById("loginForm").addEventListener("submit", async (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        const payload = {
            username: formData.get("username"),
            password: formData.get("password")
        };

        const res = await fetch("auth.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(payload),
            credentials: "include"
        });

        const data = await res.json();
        if (res.ok) {
            location.reload();
        } else {
            document.getElementById("loginMsg").textContent = data.error || "Login failed";
        }
    });
    </script>

<?php else: ?>
    <h2>Welcome, Admin</h2>

    <!-- Logout button -->
    <button id="logoutBtn">Logout</button>
    <script>
        document.getElementById("logoutBtn").addEventListener("click", async () => {
        const res = await fetch("auth.php", { method: "DELETE", credentials: "include" });
        const data = await res.json();
        alert(data.message);
        window.location.href = "index.php";
    });
    </script>

    <!-- Message box -->
    <div id="message"></div>

    <h3>Add New Record</h3>

    <!-- Add/Edit Form -->
    <form id="userForm" novalidate>
        <input type="hidden" id="userId" name="userId">

        <input 
            type="text" 
            id="name" 
            name="name" 
            placeholder="Full Name" 
            required 
            autocomplete="name">

        <input 
            type="email" 
            id="email" 
            name="email" 
            placeholder="Email Address" 
            required 
            autocomplete="email">
        <button type="submit">Save</button>
    </form>

    <!-- Search -->
    <div class="search-container">
    <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"/>
        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </svg>
    <input type="text" id="searchBox" placeholder="Search name/email">
    </div>

    <!-- User Table -->
    <table>
        <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Actions</th></tr>
        </thead>
        <tbody id="userTable"></tbody>
    </table>

    <!-- Pagination -->
    <div class="pagination">
        <button onclick="prevPage()">Prev</button>
        <span id="pageInfo"></span>
        <button onclick="nextPage()">Next</button>
    </div>

    <script>
        const API = "api.php";
        const table = document.getElementById("userTable");
        const form = document.getElementById("userForm");
        const idField = document.getElementById("userId");
        const nameField = document.getElementById("name");
        const emailField = document.getElementById("email");
        const msgBox = document.getElementById("message");
        const searchBox = document.getElementById("searchBox");
        const pageInfo = document.getElementById("pageInfo");

        let currentPage = 1;
        let totalPages = 1;
        const limit = 5;
        let searchTimeout;

        const penSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pen-icon lucide-pen"><path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/></svg>`
        const binSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash-icon lucide-trash"><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>`

        // show message
        function showMessage(text, type="success") {
            msgBox.innerHTML = `<div class="msg ${type}">${text}</div>`;
            setTimeout(() => msgBox.innerHTML = "", 3000);
        }

        // fetch users with pagination + search
        async function loadUsers(page=currentPage) {
            const search = searchBox.value.trim();
            const res = await fetch(`${API}?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`);
            const result = await res.json();

           table.innerHTML = result.data.map((u, index) => `
                <tr>
                    <td>${(page - 1) * limit + index + 1}</td>
                    <td>${u.name}</td>
                    <td>${u.email}</td>
                    <td>
                        <button class="actionBtn" title="Edit" onclick="editUser(${u.id}, '${u.name}', '${u.email}')">${penSVG}</button>
                        <button class="actionBtn" title="Delete" onclick="deleteUser(${u.id})">${binSVG}</button>
                    </td>
                </tr>
            `).join("");

            currentPage = result.page;
            totalPages = Math.ceil(result.total / result.limit);
            pageInfo.innerText = `Page ${currentPage} of ${totalPages}`;
        }

        // prev/next
        function prevPage() { if (currentPage > 1) loadUsers(currentPage - 1); }
        function nextPage() { if (currentPage < totalPages) loadUsers(currentPage + 1); }

        // create or update user
        form.onsubmit = async e => {
            e.preventDefault();
            const id = idField.value;
            const user = { name: nameField.value, email: emailField.value };

            try {
                let res;
                if (id) {
                    res = await fetch(`${API}?id=${id}`, {
                        method: "PUT",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(user)
                    });
                } else {
                    res = await fetch(API, {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(user)
                    });
                }

                const data = await res.json();
                if (!res.ok) throw new Error(data.error || "Failed");

                showMessage(data.message, "success");
                form.reset();
                idField.value = "";
                loadUsers(1); // refresh from page 1
            } catch (err) {
                showMessage(err.message, "error");
            }
        };

        // edit user
        function editUser(id, name, email) {
            idField.value = id;
            nameField.value = name;
            emailField.value = email;
        }

        // delete user
        async function deleteUser(id) {
            if (!confirm("Delete this user?")) return;
            try {
                const res = await fetch(`${API}?id=${id}`, { method: "DELETE" });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || "Delete failed");

                showMessage(data.message, "success");
                loadUsers(currentPage);
            } catch (err) {
                showMessage(err.message, "error");
            }
        }

        // live search (debounce typing)
        searchBox.addEventListener("input", () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadUsers(1);
            }, 400); // wait 400ms after typing
        });

        // init load
        loadUsers();
    </script>
<?php endif; ?>

</body>
</html>
