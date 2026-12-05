<?php

class User
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function register($name, $email, $password)
    {
        // Check if email already exists
        $check = $this->pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->rowCount() > 0) {
            return "Email already exists!";
        }

        // Hash password
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Insert new user
        $sql = "INSERT INTO users (name, email, password_hash)
                VALUES (?, ?, ?)";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            $name,
            $email,
            $hashedPassword
        ]);

        return true;
    }
    public function login($email, $password)
{
    $sql = "SELECT * FROM users WHERE email = ?";

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        return $user;
    }

    return false;
}
}