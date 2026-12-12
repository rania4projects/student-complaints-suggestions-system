/*
 * Category class
 * Represents one request category loaded from the MySQL CATEGORIES table.
 */
class Category {
    constructor(data = {}) {
        this.id = data.id ?? data.CategoryID ?? null;
        this.name = data.name ?? data.CategoryName ?? '';
        this.description = data.description ?? data.Description ?? '';
    }

    toString() {
        return this.name;
    }
}
