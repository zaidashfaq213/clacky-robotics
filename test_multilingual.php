<?php
session_start();
require './includes/languages.php';

// Test all languages
$languages = ['en', 'fr', 'ht', 'sp'];

echo "<h1>Multilingual System Test</h1>";

foreach ($languages as $lang) {
    echo "<h2>Language: $lang</h2>";
    echo "<p><strong>Welcome Back:</strong> " . getText('welcome_back', $lang) . "</p>";
    echo "<p><strong>Create Account:</strong> " . getText('create_account', $lang) . "</p>";
    echo "<p><strong>Login:</strong> " . getText('login', $lang) . "</p>";
    echo "<p><strong>Sign Up:</strong> " . getText('sign_up', $lang) . "</p>";
    echo "<p><strong>Search:</strong> " . getText('search_placeholder', $lang) . "</p>";
    echo "<p><strong>Upload:</strong> " . getText('upload', $lang) . "</p>";
    echo "<p><strong>Activity:</strong> " . getText('activity', $lang) . "</p>";
    echo "<p><strong>Profile:</strong> " . getText('profile', $lang) . "</p>";
    echo "<hr>";
}

// Test current language
echo "<h2>Current Language Test</h2>";
echo "<p>Current language: " . getCurrentLanguage() . "</p>";
echo "<p>Welcome message: " . getText('welcome_back', getCurrentLanguage()) . "</p>";

// Test language switching
echo "<h2>Language Switching Test</h2>";
echo "<form method='post'>";
echo "<select name='test_lang'>";
echo "<option value='en'>English</option>";
echo "<option value='fr'>Français</option>";
echo "<option value='ht'>Kreyòl Ayisyen</option>";
echo "<option value='sp'>Spanish</option>";
echo "</select>";
echo "<input type='submit' value='Test Language'>";
echo "</form>";

if ($_POST['test_lang']) {
    $_SESSION['user_language'] = $_POST['test_lang'];
    echo "<p>Language changed to: " . $_POST['test_lang'] . "</p>";
    echo "<p>Welcome message: " . getText('welcome_back', $_POST['test_lang']) . "</p>";
}
?> 