<?php

function calculateGrade(float $score): array
{
    if ($score >= 70) {
        return ['grade' => 'A', 'grade_point' => 4.0];
    } elseif ($score >= 60) {
        return ['grade' => 'B', 'grade_point' => 3.0];
    } elseif ($score >= 50) {
        return ['grade' => 'C', 'grade_point' => 2.0];
    } elseif ($score >= 45) {
        return ['grade' => 'D', 'grade_point' => 1.0];
    } else {
        return ['grade' => 'F', 'grade_point' => 0.0];
    }
}

function calculateGPA(array $results): float
{
    if (empty($results)) {
        return 0.00;
    }

    $totalPoints = 0.0;
    $totalUnits = 0;

    foreach ($results as $result) {
        $gradePoint = isset($result['grade_point']) ? (float)$result['grade_point'] : 0.0;
        $creditUnit = isset($result['credit_unit']) ? (int)$result['credit_unit'] : 0;
        $totalPoints += ($gradePoint * $creditUnit);
        $totalUnits += $creditUnit;
    }

    if ($totalUnits === 0) {
        return 0.00;
    }

    return round($totalPoints / $totalUnits, 2);
}

function getGPAClass(float $gpa): string
{
    if ($gpa >= 3.50) {
        return 'Distinction';
    } elseif ($gpa >= 3.00) {
        return 'Upper Credit';
    } elseif ($gpa >= 2.00) {
        return 'Lower Credit';
    } elseif ($gpa >= 1.00) {
        return 'Pass';
    } else {
        return 'Fail';
    }
}

function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function generateCSRFToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken(string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function isAdmin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
