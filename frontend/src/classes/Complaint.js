/*
 * Complaint class extends StudentRequest.
 * Adds priority (private field), resolution time and rating.
 */
class Complaint extends StudentRequest {
    #priority;

    constructor(data = {}) {
        super(data);
        this.id = Number(data.id ?? data.ComplaintID ?? 0);
        this.#priority = data.priority ?? data.Priority ?? 'Medium';
        this.resolvedAt = data.resolvedAt ?? data.ResolvedAt ?? '';
        this.rating = data.rating ?? null;
    }

    get priority() { return this.#priority; }

    getType() {
        return 'complaint';
    }

    getTypeLabel() {
        return 'Complaint';
    }

    isOpen() {
        return !['Resolved', 'Closed'].includes(this.status);
    }

    canRate() {
        return !this.isOpen();
    }
}

Complaint.PRIORITIES = ['Low', 'Medium', 'High'];
Complaint.STATUSES = ['Submitted', 'Under Review', 'Assigned', 'In Progress', 'Resolved', 'Closed'];
