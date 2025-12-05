<?php
require_once '../config/config.php';

// Destroy session and redirect to login
session_destroy();
setFlashMessage('success', 'You have been logged out successfully.');
redirect('/auth/login.php');
