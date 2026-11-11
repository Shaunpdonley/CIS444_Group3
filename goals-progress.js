"use strict";

const storageKey = "recoveryTrackGoalsProgress";
const categories = ["Wellness", "Support", "Healthy habits", "Personal"];
let canSave = true;
let data = loadData();

function today() {
    const date = new Date();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return date.getFullYear() + "-" + month + "-" + day;
}

function formatDate(value) {
    return new Date(value + "T00:00:00").toLocaleDateString("en-US", {
        month: "short", day: "numeric", year: "numeric"
    });
}

function newId() {
    return Date.now().toString(36) + Math.random().toString(36).slice(2, 9);
}

function validDate(value) {
    if (typeof value !== "string" || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    const date = new Date(value + "T00:00:00");
    return value >= "1900-01-01" && !Number.isNaN(date.getTime()) &&
        date.getFullYear() === Number(value.slice(0, 4)) &&
        date.getMonth() + 1 === Number(value.slice(5, 7)) &&
        date.getDate() === Number(value.slice(8, 10));
}

function validText(value, limit, required) {
    return typeof value === "string" && value.length <= limit && (!required || value.trim().length > 0);
}

// Check saved data so a broken record does not stop the whole page.
function validData(saved) {
    if (!saved || saved.version !== 1 || !Array.isArray(saved.goals) || !Array.isArray(saved.entries)) return false;
    const goalIds = new Set();
    for (const goal of saved.goals) {
        if (!goal || !validText(goal.id, 80, true) || goalIds.has(goal.id) ||
            !validText(goal.title, 80, true) || !categories.includes(goal.category) ||
            !Number.isInteger(goal.target) || goal.target < 1 || goal.target > 10000 ||
            !validText(goal.unit, 30, true) || !validDate(goal.dueDate) ||
            !validText(goal.notes, 500, false) || !Number.isFinite(goal.createdAt) ||
            typeof goal.sample !== "boolean") return false;
        goalIds.add(goal.id);
    }
    const entryIds = new Set();
    for (const entry of saved.entries) {
        if (!entry || !validText(entry.id, 80, true) || entryIds.has(entry.id) ||
            !goalIds.has(entry.goalId) || !Number.isInteger(entry.amount) ||
            entry.amount < 1 || entry.amount > 10000 || !validDate(entry.date) ||
            !validText(entry.notes, 500, false) || !Number.isFinite(entry.createdAt)) return false;
        entryIds.add(entry.id);
    }
    return true;
}

function storageNotice(text) {
    const message = document.getElementById("storageMessage");
    message.textContent = text;
    message.hidden = false;
}

function loadData() {
    try {
        const saved = localStorage.getItem(storageKey);
        if (saved !== null) {
            const parsed = JSON.parse(saved);
            if (!validData(parsed)) throw new Error("Invalid saved data");
            return parsed;
        }
    } catch (error) {
        canSave = false;
        storageNotice("Saved browser data could not be loaded. Changes on this page will last only for this visit, and existing stored data will not be replaced.");
    }
    return { version: 1, goals: [], entries: [] };
}

// PHP and the database can replace these storage steps later.
function saveData() {
    if (!canSave) return false;
    try {
        localStorage.setItem(storageKey, JSON.stringify(data));
        return true;
    } catch (error) {
        canSave = false;
        storageNotice("Browser storage is unavailable or full. New changes on this page will last only for this visit.");
        return false;
    }
}

function announce(text, saved) {
    document.getElementById("pageMessage").textContent = text + (saved ? "" : " Changes are kept only for this visit.");
}

function goalTotals(goal) {
    const amount = data.entries.filter(entry => entry.goalId === goal.id)
        .reduce((total, entry) => total + entry.amount, 0);
    const percent = Math.min(100, Math.floor(amount / goal.target * 100));
    let status = "active";
    if (amount >= goal.target) status = "completed";
    else if (goal.dueDate < today()) status = "overdue";
    return { amount, percent, status };
}

function goalName(goal) {
    return goal.title + (goal.sample ? " (sample)" : "");
}

function makeGoalCard(goal) {
    const card = document.getElementById("goalCardTemplate").content.firstElementChild.cloneNode(true);
    const totals = goalTotals(goal);
    card.querySelector(".category-label").textContent = goal.category;
    // textContent keeps anything typed by a user as plain text.
    card.querySelector(".goal-title").textContent = goal.title;
    const notes = card.querySelector(".goal-notes");
    if (notes) {
        notes.textContent = goal.notes;
        notes.hidden = !goal.notes;
    }
    const badge = card.querySelector(".status-badge");
    badge.textContent = { active: "In progress", completed: "Completed", overdue: "Past target date" }[totals.status];
    badge.classList.add(totals.status);
    card.querySelector(".goal-amount").textContent = totals.amount + " / " + goal.target + " " + goal.unit;
    card.querySelector(".goal-percent").textContent = totals.percent + "%";
    const bar = card.querySelector("progress");
    bar.value = totals.percent;
    bar.setAttribute("aria-label", goal.title + ": " + totals.percent + "% complete");
    card.querySelector(".goal-due").textContent = "Target: " + formatDate(goal.dueDate);
    card.querySelector(".sample-label").hidden = !goal.sample;

    const editButton = card.querySelector(".edit-goal");
    if (editButton) {
        const deleteButton = card.querySelector(".delete-goal");
        editButton.setAttribute("aria-label", "Edit goal: " + goal.title);
        deleteButton.setAttribute("aria-label", "Delete goal: " + goal.title);
        editButton.addEventListener("click", () => editGoal(goal.id));
        deleteButton.addEventListener("click", () => deleteGoal(goal.id));
        card.querySelector(".log-link").href = "progress.html?goal=" + encodeURIComponent(goal.id);
    } else {
        const button = card.querySelector(".choose-goal");
        button.setAttribute("aria-label", "Log progress for: " + goal.title);
        button.addEventListener("click", () => {
            resetEntryForm();
            document.getElementById("entryGoal").value = goal.id;
            updateUnitHelp();
            document.getElementById("entryAmount").focus();
        });
    }
    return card;
}

function renderGoals() {
    const search = document.getElementById("goalSearch").value.trim().toLowerCase();
    const filter = document.getElementById("goalFilter").value;
    const sort = document.getElementById("goalSort").value;
    const goals = data.goals.filter(goal => {
        const totals = goalTotals(goal);
        const matchesSearch = (goal.title + " " + goal.notes).toLowerCase().includes(search);
        const matchesStatus = filter === "all" || totals.status === filter ||
            (filter === "active" && totals.status === "overdue");
        return matchesSearch && matchesStatus;
    });
    goals.sort((a, b) => {
        if (sort === "newest") return b.createdAt - a.createdAt;
        if (sort === "title") return a.title.localeCompare(b.title);
        if (sort === "progress") return goalTotals(b).percent - goalTotals(a).percent;
        return a.dueDate.localeCompare(b.dueDate);
    });
    const list = document.getElementById("goalList");
    list.replaceChildren();
    goals.forEach(goal => list.append(makeGoalCard(goal)));
    document.getElementById("goalCount").textContent = goals.length + " of " + data.goals.length + " goals shown";
    document.getElementById("goalsEmpty").hidden = goals.length > 0;
    document.getElementById("loadSamples").hidden = data.goals.length > 0;
    document.getElementById("goalsEmptyTitle").textContent = data.goals.length ? "No matching goals" : "Start with one small goal";
    document.getElementById("goalsEmptyText").textContent = data.goals.length ?
        "Try another search or choose a different status." :
        "Use the form to add a goal, or try a few labeled sample goals to see how these pages work.";
}

function resetGoalForm() {
    document.getElementById("goalForm").reset();
    document.getElementById("goalId").value = "";
    document.getElementById("goalFormTitle").textContent = "Add a Goal";
    document.getElementById("saveGoalButton").textContent = "Add Goal";
    document.getElementById("cancelGoalEdit").hidden = true;
    document.getElementById("goalFormMessage").textContent = "";
}

function editGoal(id) {
    const goal = data.goals.find(item => item.id === id);
    if (!goal) return;
    document.getElementById("goalId").value = goal.id;
    document.getElementById("goalTitle").value = goal.title;
    document.getElementById("goalCategory").value = goal.category;
    document.getElementById("goalTarget").value = goal.target;
    document.getElementById("goalUnit").value = goal.unit;
    document.getElementById("goalDueDate").value = goal.dueDate;
    document.getElementById("goalNotes").value = goal.notes;
    document.getElementById("goalFormTitle").textContent = "Edit Goal";
    document.getElementById("saveGoalButton").textContent = "Save Changes";
    document.getElementById("cancelGoalEdit").hidden = false;
    document.getElementById("goalFormMessage").textContent = "";
    document.getElementById("goalTitle").focus();
}

function deleteGoal(id) {
    const goal = data.goals.find(item => item.id === id);
    if (!goal || !confirm('Delete "' + goal.title + '" and all its progress updates?')) return;
    data.goals = data.goals.filter(item => item.id !== id);
    data.entries = data.entries.filter(entry => entry.goalId !== id);
    const saved = saveData();
    if (document.getElementById("goalId").value === id) resetGoalForm();
    renderGoals();
    announce("Goal and its progress updates deleted.", saved);
}

function submitGoal(event) {
    event.preventDefault();
    const id = document.getElementById("goalId").value;
    const title = document.getElementById("goalTitle").value.trim();
    const category = document.getElementById("goalCategory").value;
    const target = Number(document.getElementById("goalTarget").value);
    const unit = document.getElementById("goalUnit").value.trim();
    const dueDate = document.getElementById("goalDueDate").value;
    const notes = document.getElementById("goalNotes").value.trim();
    const message = document.getElementById("goalFormMessage");
    if (!title || !unit || !categories.includes(category) || !Number.isInteger(target) ||
        target < 1 || target > 10000 || !validDate(dueDate)) {
        message.textContent = "Enter a name, category, whole-number target, unit, and valid date.";
        return;
    }
    const existing = data.goals.find(goal => goal.id === id);
    if (id && !existing) {
        message.textContent = "This goal no longer exists. Cancel the edit to add a new goal.";
        return;
    }
    if (existing) Object.assign(existing, { title, category, target, unit, dueDate, notes });
    else data.goals.push({ id: newId(), title, category, target, unit, dueDate, notes, createdAt: Date.now(), sample: false });
    const saved = saveData();
    resetGoalForm();
    renderGoals();
    announce(existing ? "Goal updated." : "Goal added. Open Progress to record your first update.", saved);
}

function loadSamples() {
    if (data.goals.length) return;
    const examples = [
        { title: "Go for a walk", category: "Wellness", target: 5, unit: "walks", notes: "Take a short walk after class.", amount: 2 },
        { title: "Attend support meetings", category: "Support", target: 3, unit: "meetings", notes: "Make time to connect with others.", amount: 1 },
        { title: "Write in my journal", category: "Healthy habits", target: 3, unit: "entries", notes: "Write down one thing that went well.", amount: 3 }
    ];
    examples.forEach(example => {
        const id = newId();
        data.goals.push({ id, title: example.title, category: example.category, target: example.target,
            unit: example.unit, dueDate: today(), notes: example.notes, createdAt: Date.now(), sample: true });
        data.entries.push({ id: newId(), goalId: id, amount: example.amount, date: today(),
            notes: "Sample update for the class project demo.", createdAt: Date.now() });
    });
    const saved = saveData();
    renderGoals();
    announce("Three sample goals added. You can edit or delete them like any other goal.", saved);
}

function fillGoalSelect(select, firstLabel, firstValue) {
    const previous = select.value;
    select.replaceChildren(new Option(firstLabel, firstValue));
    data.goals.forEach(goal => select.add(new Option(goalName(goal), goal.id)));
    if (data.goals.some(goal => goal.id === previous)) select.value = previous;
}

function updateUnitHelp() {
    const goal = data.goals.find(item => item.id === document.getElementById("entryGoal").value);
    document.getElementById("entryUnitHelp").textContent = goal ?
        "Unit: " + goal.unit + ". Add only the amount completed this time; updates are added together." :
        "Choose a goal to see its unit.";
}

function renderProgress() {
    const totals = data.goals.map(goalTotals);
    const completed = totals.filter(item => item.status === "completed").length;
    document.getElementById("activeGoals").textContent = data.goals.length - completed;
    document.getElementById("completedGoals").textContent = completed;
    document.getElementById("overdueGoals").textContent = totals.filter(item => item.status === "overdue").length;
    const average = totals.length ? Math.round(totals.reduce((sum, item) => sum + item.percent, 0) / totals.length) : 0;
    document.getElementById("averageProgress").textContent = average + "%";
    const list = document.getElementById("progressList");
    list.replaceChildren();
    data.goals.forEach(goal => list.append(makeGoalCard(goal)));
    document.getElementById("progressEmpty").hidden = data.goals.length > 0;
    document.getElementById("entryFields").disabled = data.goals.length === 0;
    document.getElementById("noGoalsNote").hidden = data.goals.length > 0;
    fillGoalSelect(document.getElementById("entryGoal"), "Choose a goal", "");
    fillGoalSelect(document.getElementById("historyGoal"), "All goals", "all");
    updateUnitHelp();
    renderHistory();
}

function renderHistory() {
    const filter = document.getElementById("historyGoal").value;
    const oldest = document.getElementById("historySort").value === "oldest";
    const entries = data.entries.filter(entry => filter === "all" || entry.goalId === filter);
    entries.sort((a, b) => {
        const difference = a.date.localeCompare(b.date) || a.createdAt - b.createdAt;
        return oldest ? difference : -difference;
    });
    const list = document.getElementById("entryList");
    list.replaceChildren();
    entries.forEach(entry => {
        const goal = data.goals.find(item => item.id === entry.goalId);
        const card = document.getElementById("entryCardTemplate").content.firstElementChild.cloneNode(true);
        card.querySelector(".entry-title").textContent = goalName(goal);
        const date = card.querySelector(".entry-date");
        date.textContent = formatDate(entry.date);
        date.dateTime = entry.date;
        card.querySelector(".entry-amount").textContent = "+" + entry.amount + " " + goal.unit;
        card.querySelector(".entry-notes").textContent = entry.notes;
        card.querySelector(".entry-notes").hidden = !entry.notes;
        const editButton = card.querySelector(".edit-entry");
        const deleteButton = card.querySelector(".delete-entry");
        editButton.setAttribute("aria-label", "Edit update for " + goal.title + " on " + formatDate(entry.date));
        deleteButton.setAttribute("aria-label", "Delete update for " + goal.title + " on " + formatDate(entry.date));
        editButton.addEventListener("click", () => editEntry(entry.id));
        deleteButton.addEventListener("click", () => deleteEntry(entry.id));
        list.append(card);
    });
    document.getElementById("entryCount").textContent = entries.length + " of " + data.entries.length + " updates shown";
    document.getElementById("historyEmpty").hidden = entries.length > 0;
    document.getElementById("historyEmpty").textContent = data.entries.length ?
        "No updates for this goal yet." : "No updates yet. Use the form to record your progress.";
}

function resetEntryForm() {
    document.getElementById("entryForm").reset();
    document.getElementById("entryId").value = "";
    document.getElementById("entryDate").value = today();
    document.getElementById("entryDate").max = today();
    document.getElementById("entryGoal").disabled = false;
    document.getElementById("entryFormTitle").textContent = "Log Progress";
    document.getElementById("saveEntryButton").textContent = "Save Progress";
    document.getElementById("cancelEntryEdit").hidden = true;
    document.getElementById("entryFormMessage").textContent = "";
    updateUnitHelp();
}

function editEntry(id) {
    const entry = data.entries.find(item => item.id === id);
    if (!entry) return;
    document.getElementById("entryId").value = entry.id;
    document.getElementById("entryGoal").value = entry.goalId;
    document.getElementById("entryGoal").disabled = true;
    document.getElementById("entryAmount").value = entry.amount;
    document.getElementById("entryDate").value = entry.date;
    document.getElementById("entryNotes").value = entry.notes;
    document.getElementById("entryFormTitle").textContent = "Edit Progress Update";
    document.getElementById("saveEntryButton").textContent = "Save Changes";
    document.getElementById("cancelEntryEdit").hidden = false;
    document.getElementById("entryFormMessage").textContent = "";
    updateUnitHelp();
    document.getElementById("entryAmount").focus();
}

function deleteEntry(id) {
    if (!confirm("Delete this progress update? The goal total will be recalculated.")) return;
    data.entries = data.entries.filter(entry => entry.id !== id);
    const saved = saveData();
    if (document.getElementById("entryId").value === id) resetEntryForm();
    renderProgress();
    announce("Progress update deleted. Goal totals updated.", saved);
}

function submitEntry(event) {
    event.preventDefault();
    const id = document.getElementById("entryId").value;
    const goalId = document.getElementById("entryGoal").value;
    const amount = Number(document.getElementById("entryAmount").value);
    const date = document.getElementById("entryDate").value;
    const notes = document.getElementById("entryNotes").value.trim();
    const message = document.getElementById("entryFormMessage");
    if (!data.goals.some(goal => goal.id === goalId) || !Number.isInteger(amount) ||
        amount < 1 || amount > 10000 || !validDate(date) || date > today()) {
        message.textContent = "Choose a goal, enter a whole-number amount from 1 to 10000, and use today's date or an earlier date.";
        return;
    }
    const existing = data.entries.find(entry => entry.id === id);
    if (id && !existing) {
        message.textContent = "This update no longer exists. Cancel the edit to add a new update.";
        return;
    }
    if (existing) Object.assign(existing, { amount, date, notes });
    else data.entries.push({ id: newId(), goalId, amount, date, notes, createdAt: Date.now() });
    const saved = saveData();
    resetEntryForm();
    renderProgress();
    document.getElementById("entryGoal").value = goalId;
    updateUnitHelp();
    announce(existing ? "Progress update changed. Goal totals updated." : "Progress saved. Keep taking it one step at a time.", saved);
}

// Only run the setup needed by the page that is open.
if (document.getElementById("goalForm")) {
    document.getElementById("goalForm").addEventListener("submit", submitGoal);
    document.getElementById("cancelGoalEdit").addEventListener("click", resetGoalForm);
    document.getElementById("loadSamples").addEventListener("click", loadSamples);
    document.getElementById("goalSearch").addEventListener("input", renderGoals);
    document.getElementById("goalFilter").addEventListener("change", renderGoals);
    document.getElementById("goalSort").addEventListener("change", renderGoals);
    renderGoals();
}

if (document.getElementById("entryForm")) {
    document.getElementById("entryForm").addEventListener("submit", submitEntry);
    document.getElementById("cancelEntryEdit").addEventListener("click", resetEntryForm);
    document.getElementById("entryGoal").addEventListener("change", updateUnitHelp);
    document.getElementById("historyGoal").addEventListener("change", renderHistory);
    document.getElementById("historySort").addEventListener("change", renderHistory);
    renderProgress();
    resetEntryForm();
    const requestedGoal = new URLSearchParams(window.location.search).get("goal");
    if (requestedGoal) {
        if (data.goals.some(goal => goal.id === requestedGoal)) {
            document.getElementById("entryGoal").value = requestedGoal;
            updateUnitHelp();
        } else announce("That goal could not be found. Choose a saved goal or add one on the Goals page.", true);
    }
}

// Refresh totals if a goal is changed in another tab.
window.addEventListener("storage", event => {
    if ((event.key === storageKey || event.key === null) && canSave) {
        data = loadData();
        if (document.getElementById("goalForm")) renderGoals();
        if (document.getElementById("entryForm")) {
            if (!data.entries.some(entry => entry.id === document.getElementById("entryId").value)) resetEntryForm();
            renderProgress();
        }
    }
});
