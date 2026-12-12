/*
 * Student class extends User (inheritance).
 */
class Student extends User {
    #studentNumber;   // college student ID, e.g. S20230001

    constructor(id, name, email, studentNumber = '') {
        super(id, name, email, 'student');
        this.#studentNumber = studentNumber || '';
    }

    get studentNumber() { return this.#studentNumber; }

    getRoleLabel() {
        return 'Student';
    }

    getMenu() {
        return [
            ['dashboard', 'Dashboard'],
            ['submit-complaint', 'Submit Complaint'],
            ['submit-suggestion', 'Submit Suggestion'],
            ['requests', 'My Requests'],
            ['responses', 'View Responses'],
            ['profile', 'My Profile'],
        ];
    }
}
