/*
 * Suggestion class extends StudentRequest.
 */
class Suggestion extends StudentRequest {
    constructor(data = {}) {
        super(data);
        this.id = Number(data.id ?? data.SuggestionID ?? 0);
    }

    getType() {
        return 'suggestion';
    }

    getTypeLabel() {
        return 'Suggestion';
    }

    isOpen() {
        return ['Submitted', 'Under Review'].includes(this.status);
    }
}

Suggestion.STATUSES = ['Submitted', 'Under Review', 'Accepted', 'Rejected', 'Implemented'];
