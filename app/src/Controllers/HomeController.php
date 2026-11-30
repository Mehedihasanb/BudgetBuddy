<?php

namespace App\Controllers;

use App\Core\Database;

class HomeController
{
    public function home($vars = [])
    {
        // temporary page to check the setup, will be replaced by a real view
        try {
            Database::getConnection();
            $dbStatus = 'connected';
        } catch (\PDOException $e) {
            $dbStatus = 'not connected';
        }

        echo "<h1>BudgetBuddy</h1><p>Database: {$dbStatus}</p>";
    }
}
