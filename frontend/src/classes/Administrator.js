/*
 * Administrator class extends User (inheritance).
 * Represents the System Administrator role.
 */
class Administrator extends User {
    constructor(id, name, email) {
        super(id, name, email, 'system_admin');
    }

    getRoleLabel() {
        return 'System Administrator';
    }

    getMenu() {
        return [
            ['dashboard', 'Dashboard'],
            ['students', 'Manage Students'],
            ['staff', 'Manage College Staff'],
            ['categories', 'Manage Categories'],
            ['assign', 'Assign Requests'],
            ['all-requests', 'All Requests'],
            ['reports', 'View Reports'],
            ['settings', 'System Settings'],
            ['profile', 'My Profile'],
        ];
    }
}
