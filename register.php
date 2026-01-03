<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        echo "Username and password required.";
        exit;
    }

    // Hash the password properly
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hashed]);
        echo "User registered successfully.<br>";
        echo "Username: {$username}<br>";
        echo "Password (plain): {$password}<br>";
        echo "Password (hash): {$hashed}<br>";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
} else {
    // Show simple register form
    ?>
    <link rel="stylesheet" href="styles/home.css">
    <h2>Register User</h2>
    <form method="POST">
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
        <button type="submit">Register</button>
    </form>
    <?php
}
