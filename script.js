"use strict";
const dateOutput = document.getElementById("date");
if (dateOutput) dateOutput.textContent = "Today is " + new Date().toLocaleDateString("en-US", { weekday: "long", year: "numeric", month: "long", day: "numeric" });
