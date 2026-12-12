// Schedule filter
function filterClasses(type, clickedBtn) {
    let buttons = document.querySelectorAll(".filters button");
    for (let i = 0; i < buttons.length; i++) {
        buttons[i].classList.remove("active");
    }
    clickedBtn.classList.add("active");

    let rows = document.querySelectorAll("#classTable tr");
    let count = 0;

    for (let i = 1; i < rows.length; i++) {
        let rowType = rows[i].getAttribute("data-type");

        if (type === "all" || rowType === type) {
            rows[i].style.display = "";
            count++;
        } else {
            rows[i].style.display = "none";
        }
    }

    let filterMsg = document.getElementById("filterMsg");
    if (filterMsg) {
        filterMsg.innerHTML = "Showing <strong>" + count + "</strong> classes";
    }
}

// Trainers search and specialty filter
function filterTrainers() {
    let searchInput = document.getElementById("searchInput");
    let specFilter = document.getElementById("specFilter");
    let cards = document.querySelectorAll("#trainersGrid .trainer-card");
    let noResults = document.getElementById("noResults");
    let trainerCount = document.getElementById("trainerCount");

    if (!searchInput || !specFilter) {
        return;
    }

    let search = searchInput.value.toLowerCase().trim();
    let spec = specFilter.value;
    let visibleCount = 0;

    for (let i = 0; i < cards.length; i++) {
        let name = cards[i].getAttribute("data-name") || "";
        let cardSpec = cards[i].getAttribute("data-spec") || "";

        let matchName = name.includes(search);
        let matchSpec = (spec === "all") || (cardSpec === spec);

        if (matchName && matchSpec) {
            cards[i].style.display = "";
            visibleCount++;
        } else {
            cards[i].style.display = "none";
        }
    }

    if (trainerCount) {
        trainerCount.innerHTML = visibleCount + " trainers";
    }

    if (noResults) {
        noResults.style.display = visibleCount === 0 ? "block" : "none";
    }
}

// Membership form reset
function resetForm() {
    let form = document.getElementById("membershipForm");
    if (form) {
        form.reset();
    }
}

// Confirm delete forms
let deleteForms = document.querySelectorAll("form[data-confirm]");
for (let i = 0; i < deleteForms.length; i++) {
    deleteForms[i].addEventListener("submit", function (e) {
        let msg = this.getAttribute("data-confirm");
        if (!confirm(msg)) {
            e.preventDefault();
        }
    });
}
