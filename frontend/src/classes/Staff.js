/*
 * Staff class extends User (inheritance).
 * Represents the College Staff role.
 */
class Staff extends User {
    constructor(id, name, email) {
        super(id, name, email, 'college_staff');
    }

    getRoleLabel() {
        return 'College Staff';
    }

    getMenu() {
        return [
            ['dashboard', 'Dashboard'],
            ['assigned', 'Assigned Requests'],
            ['profile', 'My Profile'],
        ];
    }
}
