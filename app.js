const API_URL = "api.php";

let listings = [];
let currentFilter = "all";

// ELEMENTS
const listingGrid = document.getElementById("listingsGrid");
const listingForm = document.getElementById("listingForm");
const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const sortFilter = document.getElementById("sortFilter");

// LOAD LISTINGS FROM MYSQL
async function loadListings() {
    try {
        const response = await fetch(API_URL);
        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message);
        }

        listings = result.data || [];

        renderListings();
        updateStats();

    } catch (error) {
        console.error("Loading error:", error);

        if (listingGrid) {
            listingGrid.innerHTML = `
                <div class="empty-state">
                    <h3>Unable to connect</h3>
                    <p>Check if Apache and MySQL are running in XAMPP.</p>
                </div>
            `;
        }
    }
}

// ESCAPE HTML
function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, char => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[char]);
}

// UPDATE STATISTICS
function updateStats() {
    const total = listings.length;

    const active = listings.filter(item =>
        item.status === "Active"
    ).length;

    const reunited = listings.filter(item =>
        item.status === "Reunited"
    ).length;

    const totalElement = document.getElementById("totalListings");
    const activeElement = document.getElementById("activeListings");
    const reunitedElement = document.getElementById("reunitedListings");

    if (totalElement) totalElement.textContent = total;
    if (activeElement) activeElement.textContent = active;
    if (reunitedElement) reunitedElement.textContent = reunited;
}

// FILTER LISTINGS
function getFilteredListings() {
    let filtered = [...listings];

    if (currentFilter !== "all") {
        filtered = filtered.filter(item =>
            item.type.toLowerCase() === currentFilter ||
            item.status.toLowerCase() === currentFilter
        );
    }

    const category = categoryFilter?.value || "all";

    if (category !== "all") {
        filtered = filtered.filter(item =>
            item.category === category
        );
    }

    const search = searchInput?.value.toLowerCase().trim() || "";

    if (search) {
        filtered = filtered.filter(item => {
            const content = [
                item.title,
                item.category,
                item.location,
                item.description,
                item.contact_name
            ].join(" ").toLowerCase();

            return content.includes(search);
        });
    }

    const sort = sortFilter?.value || "newest";

    filtered.sort((a, b) => {
        const dateA = new Date(a.created_at);
        const dateB = new Date(b.created_at);

        return sort === "oldest"
            ? dateA - dateB
            : dateB - dateA;
    });

    return filtered;
}

// DISPLAY LISTINGS
function renderListings() {
    if (!listingGrid) return;

    const filtered = getFilteredListings();

    if (filtered.length === 0) {
        listingGrid.innerHTML = `
            <div class="empty-state">
                <h3>No listings found</h3>
                <p>Try another search or add a new report.</p>
            </div>
        `;
        return;
    }

    listingGrid.innerHTML = filtered.map(item => {
        const typeClass = item.type === "Lost"
            ? "badge-lost"
            : "badge-found";

        const statusClass = item.status === "Reunited"
            ? "badge-reunited"
            : "";

        const date = new Date(item.created_at).toLocaleDateString();

        return `
            <div class="listing-card">

                <div class="listing-top">
                    <span class="badge ${typeClass}">
                        ${escapeHTML(item.type)}
                    </span>

                    <span class="badge ${statusClass}">
                        ${escapeHTML(item.status)}
                    </span>
                </div>

                <h3>${escapeHTML(item.title)}</h3>

                <p>${escapeHTML(item.description)}</p>

                <div class="listing-info">
                    📁 Category: ${escapeHTML(item.category)}
                </div>

                <div class="listing-info">
                    📍 Location: ${escapeHTML(item.location)}
                </div>

                <div class="listing-info">
                    👤 Contact: ${escapeHTML(item.contact_name)}
                </div>

                <div class="listing-info">
                    📞 ${escapeHTML(item.contact_info)}
                </div>

                <div class="listing-info">
                    📅 ${escapeHTML(date)}
                </div>

                <div class="listing-actions">

                    ${
                        item.status === "Active"
                        ? `
                            <button
                                class="btn btn-success"
                                onclick="markReunited(${Number(item.id)})">
                                Mark as reunited ✓
                            </button>
                        `
                        : ""
                    }

                    <button
                        class="btn btn-danger"
                        onclick="deleteListing(${Number(item.id)})">
                        Delete
                    </button>

                </div>

            </div>
        `;
    }).join("");
}

// ADD LISTING
if (listingForm) {
    listingForm.addEventListener("submit", async function(event) {
        event.preventDefault();

        const formData = new FormData(listingForm);

        const data = {
            title: formData.get("title"),
            type: formData.get("type"),
            category: formData.get("category"),
            location: formData.get("location"),
            description: formData.get("description"),
            contact_name: formData.get("contact_name"),
            contact_info: formData.get("contact_info")
        };

        try {
            const response = await fetch(API_URL, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                alert("Report submitted successfully!");

                listingForm.reset();

                await loadListings();

                document.getElementById("listings")?.scrollIntoView({
                    behavior: "smooth"
                });

            } else {
                alert(result.message || "Unable to submit report.");
            }

        } catch (error) {
            console.error(error);
            alert("Server connection failed.");
        }
    });
}

// MARK AS REUNITED
async function markReunited(id) {
    if (!confirm("Mark this item as reunited?")) return;

    try {
        const response = await fetch(API_URL, {
            method: "PUT",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                id: id,
                status: "Reunited"
            })
        });

        const result = await response.json();

        if (result.success) {
            await loadListings();
        } else {
            alert(result.message);
        }

    } catch (error) {
        console.error(error);
        alert("Unable to update listing.");
    }
}

// DELETE LISTING
async function deleteListing(id) {
    if (!confirm("Are you sure you want to delete this listing?")) return;

    try {
        const response = await fetch(API_URL, {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ id: id })
        });

        const result = await response.json();

        if (result.success) {
            await loadListings();
        } else {
            alert(result.message);
        }

    } catch (error) {
        console.error(error);
        alert("Unable to delete listing.");
    }
}

// FILTER BUTTONS
function setFilter(filter) {
    currentFilter = filter;

    document.querySelectorAll("[data-filter]").forEach(button => {
        button.classList.toggle(
            "active",
            button.dataset.filter === filter
        );
    });

    renderListings();
}

// SEARCH
if (searchInput) {
    searchInput.addEventListener("input", renderListings);
}

// CATEGORY FILTER
if (categoryFilter) {
    categoryFilter.addEventListener("change", renderListings);
}

// SORT FILTER
if (sortFilter) {
    sortFilter.addEventListener("change", renderListings);
}

// NAVIGATION
document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener("click", function() {
        document.querySelectorAll(".nav-link").forEach(nav => {
            nav.classList.remove("active");
        });

        if (this.classList.contains("nav-link")) {
            this.classList.add("active");
        }
    });
});

// INITIALIZE
loadListings();