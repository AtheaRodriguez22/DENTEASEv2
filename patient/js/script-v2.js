$(document).ready(function(){

  const currentPage = window.location.pathname.split("/").pop() || "index.php";
  $(".de-navbar .nav-link").each(function(){
    const href = $(this).attr("href");
    if(href === currentPage){ $(this).addClass("active"); }
  });

  $("#searchBtn").on("click", function(){
    const name = $("#docName").val().trim();
    const spec = $("#docSpec").val();
    const area = $("#docArea").val();

    if(!spec || !area){
      alert("Please select a specialization and an area to search.");
      return;
    }
    alert(`Searching for ${name ? name : "any dentist"} — ${spec} in ${area}...`);
  });

  const $patientForm = $("#patientForm");
  if($patientForm.length){
    $patientForm.on("submit", function(){
      $(this).find(".required").each(function(){
        if($(this).val().trim() === ""){
          $(this).addClass("error");
        } else {
          $(this).removeClass("error");
        }
      });
      // no e.preventDefault() — let the browser submit normally to process-v2.php
    });
  }

  const $authTabs = $(".auth-tabs button");
  if($authTabs.length){

    function showTab(tab){
      $(".auth-tabs button").removeClass("active");
      $(`.auth-tabs button[data-tab="${tab}"]`).addClass("active");
      $(".auth-pane").removeClass("active");
      $(`#pane-${tab}`).addClass("active");
    }

    $authTabs.on("click", function(){
      showTab($(this).data("tab"));
    });
  }
});

// ---- Booking form: dentists follow the chosen service, times come from the database
document.addEventListener("DOMContentLoaded", () => {
  const serviceSelect = document.getElementById("ddlService");
  const dentistSelect = document.getElementById("txtDentist");
  const dateInput     = document.getElementById("txtApptDate");
  const timeSelect    = document.getElementById("ddlApptTime");
  const slotHint      = document.getElementById("slotHint");

  if (!serviceSelect || !dentistSelect || !dateInput || !timeSelect) {
    console.warn("DentEase booking controls not found on this page.");
    return;
  }

  const allDentists = Array.from(dentistSelect.options)
    .slice(1)
    .map((opt) => ({
      value: opt.value,
      text: opt.textContent,
      services: (opt.dataset.services || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean),
    }));

  function setTimeOption(text, hint = "") {
    timeSelect.innerHTML = `<option value="">${text}</option>`;
    if (slotHint) {
      slotHint.textContent = hint;
    }
  }

  function filterDentists(keepSelected = false) {
    const serviceId = serviceSelect.value;
    const prevValue = keepSelected ? dentistSelect.value : "";

    dentistSelect.innerHTML = "";
    if (!serviceId) {
      dentistSelect.innerHTML = '<option value="">Select a service first</option>';
      setTimeOption("Choose a service, dentist, and date first");
      return;
    }

    const matches = allDentists.filter((d) => d.services.includes(serviceId));
    const firstOpt = document.createElement("option");
    firstOpt.value = "";
    firstOpt.textContent = matches.length
      ? "Select a dentist"
      : "No dentists available for this service";
    dentistSelect.appendChild(firstOpt);

    matches.forEach((d) => {
      const opt = document.createElement("option");
      opt.value = d.value;
      opt.textContent = d.text;
      opt.dataset.services = d.services.join(",");
      if (prevValue && d.value === prevValue) {
        opt.selected = true;
      }
      dentistSelect.appendChild(opt);
    });

    if (!dentistSelect.value) {
      setTimeOption("Choose a dentist and date first");
    }
  }

  async function loadSlots() {
    const serviceId = serviceSelect.value;
    const dentistId = dentistSelect.value;
    const dateVal   = dateInput.value;

    if (!serviceId || !dentistId || !dateVal) {
      setTimeOption("Choose a service, dentist, and date first");
      return;
    }

    setTimeOption("Loading available times...");

    try {
      const params = new URLSearchParams({
        dentist: dentistId,
        date: dateVal,
      });
      const res = await fetch(`slots-v2.php?${params.toString()}`, {
        headers: { Accept: "application/json" },
        cache: "no-store",
      });
      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }

      const data = await res.json();
      const preselected = (timeSelect.dataset.selected || "").slice(0, 5);
      timeSelect.dataset.selected = "";

      if (data.state === "off") {
        const msg = "Dentist doesn't work that day";
        setTimeOption(msg, msg);
        return;
      }

      if (data.state === "blocked") {
        const msg = "Dentist is unavailable on this date";
        setTimeOption(msg, msg);
        return;
      }

      if (!Array.isArray(data.slots) || data.slots.length === 0) {
        const msg = "No available time slots for this date";
        setTimeOption(msg, msg);
        return;
      }

      timeSelect.innerHTML = '<option value="">Select an available time</option>';
      data.slots.forEach((slot) => {
        const opt = document.createElement("option");
        opt.value = slot.value;
        opt.textContent = slot.label;
        if (preselected && slot.value === preselected) {
          opt.selected = true;
        }
        timeSelect.appendChild(opt);
      });

      if (slotHint) {
        slotHint.textContent = `${data.slots.length} slot(s) available.`;
      }
    } catch (err) {
      console.error("Slot loading error:", err);
      setTimeOption("Could not load available times");
    }
  }

  serviceSelect.addEventListener("change", () => {
    filterDentists(false);
    loadSlots();
  });

  dentistSelect.addEventListener("change", loadSlots);
  dateInput.addEventListener("change", loadSlots);

  filterDentists(true);
  if (serviceSelect.value && dentistSelect.value && dateInput.value) {
    loadSlots();
  }
});
