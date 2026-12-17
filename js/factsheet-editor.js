/**
 * Factsheet edit screen behavior.
 *
 * - Accepting applications preview
 * - Deadlines: month/day lists, "Students see" choices, campus differences, "no deadlines" switch
 * - Repeating rows (contacts, English test scores, other tests): add, remove, renumber, focus
 * - Global Campus page URL shown only when Global Campus is Yes (administrators)
 * - Paste conversion before TinyMCE filters (headings to Subheading, b/i to strong/em)
 * - Checks before Update, with an error summary and per-field messages
 * - Unsaved-changes prompt
 */
(function ($) {
	"use strict";

	var daysInMonth = {
		January: 31, February: 28, March: 31, April: 30, May: 31, June: 30,
		July: 31, August: 31, September: 30, October: 31, November: 30, December: 31
	};
	var dirty = false;

	/* ---------- Accepting applications ---------- */

	function studentText() {
		var checked = $(".gsdp-accepting input:checked");
		var audience = $("[name='gsdp_certificate_admission']:checked").val() || $("[data-gsdp-certificate-admission]").attr("data-gsdp-certificate-admission");
		var yes = $(".gsdp-accepting input[value='1']");
		var yesText = "current-students" === audience ? "Open to current WSU graduate students only" : "Apply Now";
		yes.attr("data-gsdp-student", yesText);
		yes.closest("label").find(".gsdp-choice-text > span").text(yesText);
		var text = checked.attr("data-gsdp-student") || "";
		if ("current-students" === audience && "0" !== checked.val()) {
			text = "Open to current WSU graduate students only";
		}
		$("#gsdp-students-will-see-text").text(text);
	}

	/* ---------- Deadlines ---------- */

	function setDays(monthSelect) {
		var month = $(monthSelect).val();
		var daySelect = $(monthSelect).closest(".gsdp-date").find(".gsdp-deadline-day");
		var max = daysInMonth[month] || 31;
		var current = parseInt(daySelect.val(), 10);
		var day;
		daySelect.empty();
		daySelect.append($("<option>").val("").text("Day"));
		for (day = 1; day <= max; day++) {
			daySelect.append($("<option>").val(String(day)).text(String(day)));
		}
		if (current && current <= max) {
			daySelect.val(String(current));
		}
	}

	function toggleShow(radio) {
		var fieldset = $(radio).closest(".gsdp-dl-show");
		fieldset.find(".gsdp-dl-priority").prop("hidden", "priority" !== fieldset.find("input:checked").val());
	}

	function toggleCampusMode(radio) {
		var row = $(radio).closest(".gsdp-dl-campus-row");
		row.find(".gsdp-dl-campus-dates").prop("hidden", "dates" !== row.find(".gsdp-dl-campus-mode input:checked").val());
	}

	function toggleCampusShow(select) {
		$(select).closest(".gsdp-dl-campus-dates").find(".gsdp-dl-priority").prop("hidden", "priority" !== $(select).val());
	}

	function addCampus(button) {
		var box = $(button).closest(".gsdp-dl-campuses");
		var list = box.find(".gsdp-dl-campus-list");
		var max = -1;
		list.find("[name]").each(function () {
			var match = /\[campuses\]\[(\d+)\]/.exec($(this).attr("name"));
			if (match) {
				max = Math.max(max, parseInt(match[1], 10));
			}
		});
		var html = (box.find("script.gsdp-dl-campus-template").html() || "").replace(/\{\{index\}\}/g, String(max + 1));
		var row = $(html);
		list.append(row);
		row.find("select").first().trigger("focus");
		dirty = true;
	}

	function removeCampus(button) {
		var row = $(button).closest(".gsdp-dl-campus-row");
		var box = row.closest(".gsdp-dl-campuses");
		var next = row.next(".gsdp-dl-campus-row");
		if (!next.length) {
			next = row.prev(".gsdp-dl-campus-row");
		}
		row.remove();
		if (next.length) {
			next.find("select").first().trigger("focus");
		} else {
			box.find(".gsdp-dl-add-campus").trigger("focus");
		}
		dirty = true;
	}

	function toggleNoDeadlines() {
		$(".gsdp-dl-terms").prop("hidden", $("#gsdp-dl-none").is(":checked"));
	}

	function toggleNotInCas() {
		$("#gsdp-cas-codes").prop("disabled", $("#gsdp-cas-none").is(":checked"));
	}

	/* ---------- Repeating rows ---------- */

	function renumber(container) {
		var noun = container.attr("data-gsdp-noun") || "row";
		container.find("tbody tr.gsdp-row").each(function (position) {
			var number = position + 1;
			$(this).find("label.screen-reader-text").each(function () {
				$(this).text($(this).text().replace(/\s\d+$/, " " + number));
			});
			$(this).find(".gsdp-remove-row .screen-reader-text").text(" " + noun + " " + number);
		});
	}

	function nextIndex(container) {
		var max = -1;
		container.find("tbody [name]").each(function () {
			var match = /\[(\d+)\]/.exec($(this).attr("name"));
			if (match) {
				max = Math.max(max, parseInt(match[1], 10));
			}
		});
		return max + 1;
	}

	function addRow(button) {
		var container = $(button).closest(".gsdp-rows");
		var template = container.find("script.gsdp-row-template").html() || "";
		var index = nextIndex(container);
		var number = container.find("tbody tr.gsdp-row").length + 1;
		var row = $(template.replace(/\{\{index\}\}/g, String(index)).replace(/\{\{number\}\}/g, String(number)));
		container.find("tbody").append(row);
		renumber(container);
		row.find("input, select").first().trigger("focus");
		dirty = true;
	}

	function removeRow(button) {
		var row = $(button).closest("tr.gsdp-row");
		var container = row.closest(".gsdp-rows");
		var next = row.next("tr.gsdp-row");
		if (!next.length) {
			next = row.prev("tr.gsdp-row");
		}
		row.remove();
		renumber(container);
		if (next.length) {
			next.find("input, select").first().trigger("focus");
		} else {
			container.find(".gsdp-add-row").trigger("focus");
		}
		dirty = true;
	}

	/* ---------- Global Campus page URL (administrators) ---------- */

	function toggleGlobalUrl() {
		var select = $("select[data-gsdp-global]");
		if (!select.length) {
			return;
		}
		$('[data-gsdp-field="gsdp_global_URL"]').toggle("Yes" === select.val());
	}

	/* ---------- Paste ---------- */

	function preProcessPaste(html) {
		return String(html)
			.replace(/<(\/?)h[12456]\b[^>]*>/gi, "<$1h3>")
			.replace(/<(\/?)b\b[^>]*>/gi, "<$1strong>")
			.replace(/<(\/?)i\b[^>]*>/gi, "<$1em>");
	}

	function bindEditor(editor) {
		var ids = {
			gsdp_degree_description: true,
			gsdp_admission_requirements: true,
			gsdp_student_opportunities: true,
			gsdp_career_opportunities: true,
			gsdp_career_placements: true
		};
		if (!ids[editor.id]) {
			return;
		}
		editor.on("PastePreProcess", function (evt) {
			if (evt && "string" === typeof evt.content) {
				evt.content = preProcessPaste(evt.content);
			}
		});
		editor.on("change input", function () {
			dirty = true;
		});
	}

	/* ---------- Field errors ---------- */

	function describedBy(input, errorId, add) {
		var tokens = $.trim(input.attr("aria-describedby") || "").split(/\s+/).filter(function (t) {
			return t && t !== errorId;
		});
		if (add) {
			tokens.push(errorId);
		}
		if (tokens.length) {
			input.attr("aria-describedby", tokens.join(" "));
		} else {
			input.removeAttr("aria-describedby");
		}
	}

	function setError(input, message) {
		var id = input.attr("id") || "";
		var errorId = id + "-client-error";
		var holder = input.closest("td, .factsheet-primary-input");
		holder.find("#" + $.escapeSelector(errorId)).remove();
		if (message) {
			input.attr("aria-invalid", "true");
			describedBy(input, errorId, true);
			$('<p class="gsdp-field-error"></p>').attr("id", errorId).text(message).insertAfter(input.closest(".gsdp-date").length ? input.closest(".gsdp-date") : input);
		} else {
			input.removeAttr("aria-invalid");
			describedBy(input, errorId, false);
		}
	}

	function fieldLabel(input) {
		var id = input.attr("id");
		var label = id ? $("label[for='" + id + "']").first().text() : "";
		return $.trim(label) || "This field";
	}

	function checkFields() {
		var problems = [];

		$("[data-gsdp-check]").each(function () {
			var input = $(this);
			var kind = input.attr("data-gsdp-check");
			var value = $.trim(input.val());
			var message = "";
			if (input.is(":disabled") || !input.is(":visible")) {
				setError(input, "");
				return;
			}
			if ("url" === kind && "" !== value && !/^https?:\/\/\S+$/i.test(value)) {
				message = "Enter a full address that starts with https:// (or http://).";
			}
			if ("email" === kind && "" !== value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
				message = "Enter an email address such as name@wsu.edu.";
			}
			if ("count" === kind && "" !== value && !/^(0|[1-9][0-9]*)$/.test(value)) {
				message = "Enter a whole number, 0 or greater.";
			}
			setError(input, message);
			if (message) {
				problems.push({ id: input.attr("id"), label: fieldLabel(input), message: message });
			}
		});

		$(".gsdp-dl-terms .gsdp-date").each(function () {
			var date = $(this);
			var month = date.find(".gsdp-deadline-month");
			var day = date.find(".gsdp-deadline-day");
			var message = "";
			if (!date.is(":visible")) {
				setError(month, "");
				return;
			}
			if (("" === month.val()) !== ("" === day.val())) {
				message = "Choose both a month and a day.";
			}
			setError(month, message);
			if (message) {
				problems.push({ id: month.attr("id"), label: fieldLabel(month).replace(/ month$/, ""), message: message });
			}
		});

		// A visible priority deadline needs a date, and needs a program deadline beside it.
		$(".gsdp-dl-terms .gsdp-dl-priority:visible").each(function () {
			var month = $(this).find(".gsdp-deadline-month");
			var scope = $(this).closest(".gsdp-dl-campus-dates, .gsdp-dl-term");
			var program = scope.find(".gsdp-deadline-month").first();
			if (month.attr("aria-invalid") === "true") {
				return;
			}
			if ("" === month.val() && "" !== program.val()) {
				setError(month, "Choose the priority deadline, or choose another option under Students see.");
				problems.push({ id: month.attr("id"), label: fieldLabel(month).replace(/ month$/, ""), message: "Choose the priority deadline, or choose another option under Students see." });
			} else if ("" !== month.val() && "" === program.val()) {
				setError(program, "Choose the program deadline too.");
				problems.push({ id: program.attr("id"), label: fieldLabel(program).replace(/ month$/, ""), message: "Choose the program deadline too." });
			}
		});

				return problems;
	}

	function showSummary(problems) {
		$("#gsdp-save-summary").remove();
		if (!problems.length) {
			return;
		}
		var summary = $('<div id="gsdp-save-summary" class="notice notice-error gsdp-save-errors" tabindex="-1" role="alert"><p><strong>Your changes have not been saved.</strong> Fix the fields below, then select Update.</p><ul></ul></div>');
		$.each(problems, function (i, problem) {
			var item = $("<li></li>");
			if (problem.id) {
				item.append($("<a></a>").attr("href", "#" + problem.id).text(problem.label + ": " + problem.message));
			} else {
				item.text(problem.message);
			}
			summary.find("ul").append(item);
		});
		var anchor = $(".wp-header-end").first();
		if (anchor.length) {
			summary.insertAfter(anchor);
		} else {
			$("#gsdp-summary-slot").append(summary);
		}
		summary.trigger("focus");
		if (summary[0] && summary[0].scrollIntoView) {
			summary[0].scrollIntoView({ block: "start" });
		}
	}

	/* ---------- Wiring ---------- */

	$(function () {
		$("#post").attr("novalidate", "novalidate");
		toggleGlobalUrl();
		var serverSummary = $("#gsdp-server-summary");
		if (serverSummary.length) {
			serverSummary.trigger("focus");
		}
	});

	$(document).on("change", ".gsdp-accepting input", studentText);
	$(document).on("change", "[name='gsdp_certificate_admission']", studentText);
	studentText();
	$(document).on("change", ".gsdp-deadline-month", function () {
		setDays(this);
	});
	$(document).on("change", ".gsdp-dl-show input", function () {
		toggleShow(this);
	});
	$(document).on("change", ".gsdp-dl-campus-mode input", function () {
		toggleCampusMode(this);
	});
	$(document).on("change", ".gsdp-dl-campus-show", function () {
		toggleCampusShow(this);
	});
	$(document).on("click", ".gsdp-dl-add-campus", function (event) {
		event.preventDefault();
		addCampus(this);
	});
	$(document).on("click", ".gsdp-dl-remove-campus", function (event) {
		event.preventDefault();
		removeCampus(this);
	});
	$(document).on("change", "#gsdp-dl-none", toggleNoDeadlines);
	$(document).on("change", "#gsdp-cas-none", toggleNotInCas);
	$(document).on("change", "select[data-gsdp-global]", toggleGlobalUrl);
	$(document).on("click", ".gsdp-add-row", function (event) {
		event.preventDefault();
		addRow(this);
	});
	$(document).on("click", ".gsdp-remove-row", function (event) {
		event.preventDefault();
		removeRow(this);
	});
	$(document).on("click", ".gsdp-save-errors a[href^='#']", function (event) {
		var target = $(document.getElementById($(this).attr("href").slice(1)));
		if (target.length) {
			event.preventDefault();
			target.trigger("focus");
			if (target[0].scrollIntoView) {
				target[0].scrollIntoView({ block: "center" });
			}
		}
	});

	$(".factsheet-primary-inputs").on("change input", "input, select, textarea", function () {
		dirty = true;
	});

	$(window).on("beforeunload", function () {
		if (dirty) {
			return "You have unsaved factsheet changes.";
		}
	});

	$("#post").on("submit", function (event) {
		var problems = checkFields();
		if (!problems.length) {
			$("#gsdp-save-summary").remove();
			dirty = false;
			return;
		}
		event.preventDefault();
		showSummary(problems);
	});

	if (window.tinymce) {
		window.tinymce.on("AddEditor", function (event) {
			bindEditor(event.editor);
		});
	}
})(jQuery);
