/*
 * User class
 * Parent class of Student, Staff and Administrator.
 * Encapsulation: the fields are private (#) and can only be read through getters.
 * Polymorphism : every subclass overrides getRoleLabel() and getMenu().
 */
class User {
    #id;
    #name;
    #email;
    #role;

    constructor(id, name, email, role) {
        this.#id = id;
        this.#name = name;
        this.#email = email;
        this.#role = role;
    }

    get id() { return this.#id; }
    get name() { return this.#name; }
    get email() { return this.#email; }
    get role() { return this.#role; }

    getDisplayName() {
        return this.name;
    }

    getInitial() {
        return (this.name || 'U').charAt(0).toUpperCase();
    }

    hasRole(role) {
        return this.role === role;
    }

    // Overridden by Student, Staff and Administrator.
    getRoleLabel() {
        return 'User';
    }

    // Sidebar menu: [view key, label]. Overridden by each role.
    getMenu() {
        return [['dashboard', 'Dashboard'], ['profile', 'My Profile']];
    }

    // Factory: builds the right subclass object from the user data sent by PHP.
    static fromData(data) {
        const classes = { student: Student, college_staff: Staff, system_admin: Administrator };
        const RoleClass = classes[data.role] || User;
        return new RoleClass(data.id, data.name, data.email, data.studentNumber);
    }
}
