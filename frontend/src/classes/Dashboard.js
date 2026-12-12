/*
 * Dashboard class
 * Calculates the numbers shown on the student dashboard from
 * Complaint and Suggestion objects.
 */
class Dashboard {
    constructor(complaints = [], suggestions = []) {
        this.complaints = complaints;
        this.suggestions = suggestions;
    }

    totalRequests() {
        return this.complaints.length + this.suggestions.length;
    }

    // Requests that are still being handled (complaints and suggestions).
    inProgress() {
        return this.allRequests().filter((r) => r.isOpen()).length;
    }

    resolvedComplaints() {
        return this.complaints.filter((c) => !c.isOpen()).length;
    }

    allRequests() {
        return [...this.complaints, ...this.suggestions];
    }

    // The newest requests first.
    recent(count = 5) {
        return this.allRequests()
            .sort((a, b) => String(b.createdAt).localeCompare(String(a.createdAt)))
            .slice(0, count);
    }

    // Formats minutes for display, for example 95 -> '1.6 h'.
    static formatDuration(minutes) {
        if (minutes === null || minutes === undefined) return '—';
        const m = Number(minutes);
        if (m < 60) return `${Math.round(m)} min`;
        if (m < 1440) return `${(m / 60).toFixed(1)} h`;
        return `${(m / 1440).toFixed(1)} days`;
    }
}
