/*
 * StudentRequest class
 * Parent class of Complaint and Suggestion: the fields and methods both share.
 * The constructor accepts rows from any PHP endpoint (ComplaintID / id, Title / title, ...).
 * Encapsulation: status is private (#status) and is read through a getter.
 */
class StudentRequest {
    #status;

    constructor(data = {}) {
        this.title = data.title ?? data.Title ?? '';
        this.description = data.description ?? data.Description ?? '';
        this.categoryId = Number(data.categoryId ?? data.CategoryID ?? 0) || null;
        this.category = data.category ?? data.CategoryName ?? '';
        this.#status = data.status ?? data.Status ?? 'Submitted';
        this.createdAt = data.createdAt ?? data.CreatedAt ?? '';
        this.updatedAt = data.updatedAt ?? data.UpdatedAt ?? '';
        this.studentName = data.studentName ?? '';
        this.studentNumber = data.studentNumber ?? '';
        this.staffName = data.staffName ?? '';
        this.assignedStaffId = data.assignedStaffId ?? null;
        this.responses = data.responses ?? [];
    }

    get status() { return this.#status; }

    getStatus() {
        return this.status;
    }

    // Overridden: 'complaint' or 'suggestion'.
    getType() {
        return 'request';
    }

    // Overridden: 'Complaint' or 'Suggestion'.
    getTypeLabel() {
        return 'Request';
    }

    // Short code like the Phase 1 wireframes: C001, S001.
    getCode() {
        return this.getTypeLabel().charAt(0) + String(this.id).padStart(3, '0');
    }

    // CSS class for the status badge, e.g. "In Progress" -> "in-progress".
    getStatusClass() {
        return this.status.toLowerCase().replaceAll(' ', '-');
    }

    // The student may edit or delete only before staff review begins.
    canEdit() {
        return this.status === 'Submitted';
    }

    // Overridden by Complaint (suggestions cannot be rated).
    canRate() {
        return false;
    }

    getSummary() {
        return `${this.getCode()} ${this.title} - ${this.status}`;
    }
}
