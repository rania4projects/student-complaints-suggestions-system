/*
 * RequestManager class
 * ----------------------------------------------------------------------
 * The only place where JavaScript talks to PHP (client-server integration).
 * Every method sends an HTTP request with fetch(), receives JSON and
 * returns it to the React page. Requests that change data carry the
 * secret session token in the X-CRF-Token header.
 */
class RequestManager {
    #token = null;   // private: only this class can read or change the token

    setToken(token) {
        this.#token = token || null;
    }

    // Base method used by every other method.
    async request(url, method = 'GET', body = null) {
        const headers = { Accept: 'application/json' };
        if (body !== null) {
            headers['Content-Type'] = 'application/json';
        }
        if (method !== 'GET' && this.#token) {
            headers['X-CRF-Token'] = this.#token;
        }

        const response = await fetch(`backend/${url}`, {
            method,
            headers,
            credentials: 'same-origin',
            body: body !== null ? JSON.stringify(body) : undefined,
        });

        const data = await response.json().catch(() => ({ success: false, message: 'Invalid server response.' }));

        if (!response.ok || data.success === false) {
            throw new Error(data.message || 'Request failed.');
        }
        if (data.crf_token) {
            this.setToken(data.crf_token);
        }
        return data;
    }

    get(url) {
        return this.request(url, 'GET');
    }

    post(url, body = {}) {
        return this.request(url, 'POST', body);
    }

    // ---- Authentication ----------------------------------------------
    register(data) { return this.post('auth/register.php', data); }
    login(data) { return this.post('auth/login.php', data); }
    getSession() { return this.get('auth/session.php'); }

    async logout() {
        try {
            await this.post('auth/logout.php');
        } finally {
            this.setToken(null);
        }
    }

    updateProfile(name) { return this.post('auth/profile.php', { action: 'update-name', name }); }
    changePassword(currentPassword, newPassword) {
        return this.post('auth/profile.php', { action: 'change-password', currentPassword, newPassword });
    }

    // ---- Student: complaints, suggestions, responses ---------------------
    getCategoryList() { return this.get('categories/list.php'); }

    getMyComplaints() { return this.get('complaints/list.php'); }
    getComplaint(id) { return this.get(`complaints/detail.php?id=${encodeURIComponent(id)}`); }
    createComplaint(data) { return this.post('complaints/create.php', data); }
    updateComplaint(id, data) { return this.post('complaints/update.php', { id, ...data }); }
    deleteComplaint(id) { return this.post('complaints/delete.php', { id }); }
    rateComplaint(id, rating, comment) { return this.post('complaints/rate.php', { id, rating, comment }); }

    getMySuggestions() { return this.get('suggestions/list.php'); }
    getSuggestion(id) { return this.get(`suggestions/detail.php?id=${encodeURIComponent(id)}`); }
    createSuggestion(data) { return this.post('suggestions/create.php', data); }
    updateSuggestion(id, data) { return this.post('suggestions/update.php', { id, ...data }); }
    deleteSuggestion(id) { return this.post('suggestions/delete.php', { id }); }

    getMyResponses() { return this.get('responses/list.php'); }

    // ---- College staff ---------------------------------------------------
    getAssigned() { return this.get('staff/assigned.php'); }
    getAssignedRequest(type, id) {
        return this.get(`staff/detail.php?type=${encodeURIComponent(type)}&id=${encodeURIComponent(id)}`);
    }
    getStaffStats() { return this.get('staff/stats.php'); }
    updateRequestStatus(id, type, status) { return this.post('staff/update-status.php', { id, type, status }); }
    updatePriority(id, priority) { return this.post('staff/update-priority.php', { id, priority }); }
    sendResponse(id, type, message) { return this.post('staff/respond.php', { id, type, message }); }

    // ---- System administrator --------------------------------------------
    getAdminDashboard() { return this.get('administrator/dashboard.php'); }
    getReports() { return this.get('administrator/reports.php'); }

    getUsers(group) { return this.get(`administrator/users.php?group=${encodeURIComponent(group)}`); }
    createUser(data) { return this.post('administrator/users.php', { action: 'create', ...data }); }
    updateUser(data) { return this.post('administrator/users.php', { action: 'update', ...data }); }
    setUserActive(id, active) { return this.post('administrator/users.php', { action: 'set-active', id, active }); }

    getCategories() { return this.get('administrator/categories.php'); }
    createCategory(data) { return this.post('administrator/categories.php', { action: 'create', ...data }); }
    updateCategory(data) { return this.post('administrator/categories.php', { action: 'update', ...data }); }
    deleteCategory(id) { return this.post('administrator/categories.php', { action: 'delete', id }); }

    getAllRequests() { return this.get('administrator/assign.php'); }

    // ---- System settings ---------------------------------------------------
    getPublicSettings() { return this.get('settings/public.php'); }
    getSettings() { return this.get('administrator/settings.php'); }
    saveSettings(data) { return this.post('administrator/settings.php', data); }
    assignRequest(id, type, staffId) { return this.post('administrator/assign.php', { id, type, staffId }); }
}
