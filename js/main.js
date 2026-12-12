function filterClasses(cat, btn) {
    document.querySelectorAll(".filters button").forEach(function (b) {
        b.classList.remove("active");
    });
    btn.classList.add("active");

    let rows = document.querySelectorAll("#classTable tr");
    let count = 0;
    for (let i = 1; i < rows.length; i++) {
        let show = (cat === "all" || rows[i].getAttribute("data-type") === cat);
        rows[i].style.display = show ? "" : "none";
        if (show) count++;
    }

    let msg = document.getElementById("filterMsg");
    if (msg) msg.innerHTML = "Showing <strong>" + count + "</strong> classes";
}

function filterTrainers() {
    let q = document.getElementById("searchInput").value.toLowerCase().trim();
    let spec = document.getElementById("specFilter").value;
    let cards = document.querySelectorAll("#trainersGrid .trainer-card");
    let count = 0;

    cards.forEach(function (c) {
        let ok = c.getAttribute("data-name").includes(q) && (spec === "all" || c.getAttribute("data-spec") === spec);
        c.style.display = ok ? "" : "none";
        if (ok) count++;
    });

    let el = document.getElementById("trainerCount");
    if (el) el.innerHTML = count + " trainers";
}

document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
        if (!confirm(this.getAttribute("data-confirm"))) {
            e.preventDefault();
        }
    });
});
