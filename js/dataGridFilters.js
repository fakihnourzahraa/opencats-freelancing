var filterDropDownRegistry = {};
var filterIsInRegistry = {};
var filterDateRangeRegistry = {};

var filter = {
    getNames: function() {
        return {
            "==": "is equal to",
            "=~": "contains",
            "=<": "is less than",
            "=>": "is greater than",
            "=#": "has element",
            "=@": "Near",
            "=d>": "is after",
            "=d<": "is before",
            "=in": "is in",
            "=e" : "is empty",
            "=bt": "is between"
        };
    },
    makePreviousSelectionBoxesUnselectable: function(
        filterCounter,
        filterAreaID,
        selectableColumns
    ) {
        var filterArea = document.getElementById(filterAreaID);
        if (filterCounter > 1)
        {
            filterBr = document.createElement("br");
            filterBr.clear = "all";
        
            filterArea.appendChild(filterBr);

            for (var i = 1; i < filterCounter; i++)
            {
                var columnSelector = document.getElementById(filterAreaID+i+"columnName");
                if (columnSelector) columnSelector.disabled=true;

                /* IBC: a column already used stays in the list, so it can be
                 * filtered again (combined with OR - see filter.setRowTokens()). */
            }
        }
    },

    /* ------------------------------------------------------------------
     * IBC: per-row filter tokens.
     *
     * The filter string is "column<op>value" tokens joined by commas. Each
     * filter row remembers the tokens it wrote and only ever replaces
     * those, so two rows on the same column no longer overwrite each other:
     *   Interview Stage=inApplied,Interview Stage=inFirst%20Interview
     * The server combines filters on the same column with OR, and
     * different columns with AND (DataGrid.php and
     * Pipelines::filterPipelineRows()). A "between" row writes a single
     * "=bt" filter so its two bounds stay together.
     * ------------------------------------------------------------------ */
    _rowTokens: {},

    rowKey: function(filterAreaID, filterCounter) {
        return filterAreaID + "|" + filterCounter;
    },

    /* A "between" row: both bounds -> one "=bt" filter ("from~to"), so the
     * server keeps them together; one bound -> that bound alone. */
    betweenTokens: function(col, from, to, lowerOp, upperOp) {
        from = String(from || "").replace(/^\s+|\s+$/g, "");
        to   = String(to   || "").replace(/^\s+|\s+$/g, "");
        if (from !== "" && to !== "") return [{ col: col, op: "=bt", val: from + "~" + to }];
        if (from !== "") return [{ col: col, op: lowerOp, val: from }];
        if (to   !== "") return [{ col: col, op: upperOp, val: to }];
        return [];
    },

    /*
     * Replaces the tokens this row wrote earlier with newTokens
     * ([{col, op, val}], [] to clear the row). Tokens written by anything
     * else (other rows, saved filters, alphabet links) are left alone.
     */
    setRowTokens: function(instanceName, rowKey, newTokens) {
        var filterAreaElementID = "filterArea" + instanceName;
        if (!document.getElementById(filterAreaElementID)) return;

        var key = instanceName + "|" + rowKey;
        var previous = filter._rowTokens[key] || [];

        for (var p = 0; p < previous.length; p++) {
            removeOneFilter(filterAreaElementID, previous[p].col, previous[p].op, previous[p].val);
        }

        var stored = [];
        var filterArea = document.getElementById(filterAreaElementID);
        for (var n = 0; n < newTokens.length; n++) {
            var add = newTokens[n];
            if (!add || !add.col || !add.op) continue;

            var value = (add.op === "=e") ? "" : String(add.val === undefined || add.val === null ? "" : add.val);
            if (add.op !== "=e" && value === "") continue;

            filterArea.value += (filterArea.value !== "" ? "," : "") +
                urlEncode(add.col) + add.op + urlEncode(value);
            stored.push({ col: add.col, op: add.op, val: value });
        }

        filter._rowTokens[key] = stored;
    }
};

filter.FilterFactory = {}
filter.FilterFactory.createFromPossibleOperatorType = function(
    possibleOperatorType,
    filterCounter,
    filterAreaID,
    selectableColumns,
    instanceName
) {
    // We're checking for how many filters (dropdown, ranges, etc) need to be applied
    // If 1 registery, then proceed as normal, else use the default filter
    var col   = getFilterColumnNameFromOptionValue(possibleOperatorType);
    var types = getFilterColumnTypesFromOptionValue(possibleOperatorType) || "";

    if (types == "=@") {
        return new filter.NearZipCodeFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);
    }
    var hasDate  = types.indexOf("=d>") !== -1 || types.indexOf("=d<") !== -1;
    var hasRange = !hasDate && (types.indexOf("=>") !== -1 || types.indexOf("=<") !== -1);
    var hasText  = types.indexOf("=~") !== -1;
    var hasDrop = !!filterDropDownRegistry[col];
    var families = (hasDate ? 1 : 0) + (hasRange ? 1 : 0) + (hasText ? 1 : 0) + (hasDrop ? 1 : 0);

    if (families > 1) {
        return new filter.DefaultFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);
    }

    if (hasDate)  return new filter.DateRangeFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);
    if (hasRange) return new filter.RangeFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);
    if (hasDrop)  return new filter.DropDownFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);

        return new filter.DefaultFilter(possibleOperatorType, filterCounter, filterAreaID, selectableColumns, instanceName);

}

filter.Filter = function() {
}

filter.Filter.prototype.createFieldSelect = function(defaultValue, filterAreaID, filterCounter, selectableColumns) {
    var selectColumn = document.createElement("select");
    for (var i = 0; i < selectableColumns.length; i++)
    {
        selectColumn.appendChild(this.createOption(
            selectableColumns[i],
            getFilterColumnNameFromOptionValue(selectableColumns[i]),
            defaultValue == selectableColumns[i]
        ));
    }
    selectColumn.id = filterAreaID+filterCounter+"columnName";
    selectColumn.className = "inputbox";
    return selectColumn;
}


filter.Filter.prototype.createOption = function(value, innerHtml, isSelected) {
    var option = document.createElement("option");
    option.value = value;
    option.innerHTML = innerHtml;
    if (isSelected) {
        option.selected = "selected";
    } 
    return option;
}

filter.Filter.prototype.createElement = function(tagName, properties, eventListeners) {
    var element = document.createElement(tagName);
    for (var property in properties) {
        element[property] = properties[property];
    }
    if (eventListeners) {
        for (var eventName in eventListeners) {
            element.addEventListener(eventName, eventListeners[eventName]);
        }
    }
    return element;
}

filter.DefaultFilter = function(defaultValue, filterCounter, filterAreaID, selectableColumns, instanceName) {
    this.defaultValue = defaultValue;
    this.filterCounter = filterCounter;
    this.filterAreaID = filterAreaID;
    this.selectableColumns = selectableColumns;
    this.instanceName = instanceName;
}

filter.DefaultFilter.prototype = Object.create(filter.Filter.prototype);

filter.DefaultFilter.prototype.createOperatorSelect = function(currentValue, filterAreaID, filterCounter) {
    var operatorSelect = this.createElement("select", {
        id: filterAreaID + filterCounter + "operator",
        className: "inputbox",
        style: "width: 120px"
    });
    var possibleTypes = getFilterColumnTypesFromOptionValue(currentValue);
    for (var i = 0; i < possibleTypes.length;)
    {
        var possibleType;
        if (possibleTypes.substr(i, 3) === "=d>" || possibleTypes.substr(i, 3) === "=d<" || possibleTypes.substr(i, 3) === "=in" || possibleTypes.substr(i, 3) == "=bt") {
            possibleType = possibleTypes.substr(i, 3);
            i += 3;
        } else {
            possibleType = possibleTypes.substr(i, 2);
            i += 2;
        }
        var names = filter.getNames();
        if (names[possibleType]) {
            operatorSelect.appendChild(
                this.createOption(possibleType, names[possibleType])
            );
        }
    }
    return operatorSelect;
}


filter.Filter.prototype.createSelectAreaChangeHandler = function(
        selectColumn, filterCounter, filterAreaID, selectableColumns, instanceName
) {
    return function() {
        if (selectColumn._colPanel && selectColumn._colPanel.parentNode) {
            selectColumn._colPanel.parentNode.removeChild(selectColumn._colPanel);
        }

        /* IBC: the row now filters another column; drop what it wrote. */
        filter.setRowTokens(instanceName, filter.rowKey(filterAreaID, filterCounter), []);

        var newFilter = filter.FilterFactory.createFromPossibleOperatorType(
            selectColumn.value, filterCounter, filterAreaID, selectableColumns, instanceName
        );

        var filterArea = document.getElementById(filterAreaID);
        var currentFilter = selectColumn;
        while (currentFilter.parentNode && currentFilter.parentNode !== filterArea) {
            currentFilter = currentFilter.parentNode;
        }
        if (!currentFilter.parentNode) return;

        filterArea.insertBefore(newFilter.render(), currentFilter);
        filterArea.removeChild(currentFilter);
    };
}


filter.DefaultFilter.prototype.createInputAreaChangeHandler = function(instanceName, filterAreaID, filterCounter) {
    return function() {
        filter.setRowTokens(instanceName, filter.rowKey(filterAreaID, filterCounter), [{
            col: getFilterColumnNameFromOptionValue(document.getElementById(filterAreaID+filterCounter+"columnName").value),
            op:  document.getElementById(filterAreaID+filterCounter+"operator").value,
            val: document.getElementById(filterAreaID+filterCounter+"value").value
        }]);
    };
}

filter.DefaultFilter.prototype.createInputArea = function(filterAreaID, filterCounter, instanceName) {
    var inputArea = document.createElement("input");
    inputArea.id = filterAreaID+filterCounter+"value";
    inputArea.style.width="180px";
    var inputAreaChangeHandler = this.createInputAreaChangeHandler(instanceName, filterAreaID, filterCounter)
    if (inputArea.addEventListener) {
        inputArea.addEventListener("change", inputAreaChangeHandler, false);
     } else if (inputArea.attachEvent) {
        inputArea.attachEvent("onchange", inputAreaChangeHandler);
     }
     inputArea.className = "inputbox";
    return inputArea;
}

filter.DefaultFilter.prototype.buildDropDownValueWidget = function(options, onSelect) {
    var me = this;
    var select = document.createElement("select");
    select.id = me.filterAreaID + me.filterCounter + "value";
    select.className = "inputbox";
    select.style.width = "180px";

    var placeholder = document.createElement("option");
    placeholder.value = "";
    placeholder.textContent = "-- Select --";
    select.appendChild(placeholder);

    for (var i = 0; i < options.length; i++) {
        var opt = document.createElement("option");
        opt.value = options[i].value;
        opt.textContent = options[i].label;
        select.appendChild(opt);
    }

    select.addEventListener("change", onSelect);
    return select;
};

filter.DefaultFilter.prototype.render = function() {
    var me = this;
    var filterDiv = document.createElement("div");

    var selectColumn = this.createFieldSelect(this.defaultValue, this.filterAreaID, this.filterCounter, this.selectableColumns);
    selectColumn.addEventListener("change", this.createSelectAreaChangeHandler(
        selectColumn, this.filterCounter, this.filterAreaID, this.selectableColumns, this.instanceName
    ));
    filterDiv.appendChild(selectColumn);

    var operatorSelect = this.createOperatorSelect(selectColumn.value, this.filterAreaID, this.filterCounter);
    filterDiv.appendChild(operatorSelect);

    var valueArea = document.createElement("div");
    valueArea.style.cssText = "display:inline-block; vertical-align:middle;";
    filterDiv.appendChild(valueArea);

    var getColumn = function() { return getFilterColumnNameFromOptionValue(selectColumn.value); };

    var applyFilter = function() {
        var col = getColumn();
        var op  = operatorSelect.value;
        var rowKey = filter.rowKey(me.filterAreaID, me.filterCounter);

        if (op === "=bt") {
            var isDateCol = !!filterDateRangeRegistry[col];
            var gt = isDateCol ? "=d>" : "=>";
            var lt = isDateCol ? "=d<" : "=<";

            var fromEl = document.getElementById(me.filterAreaID + me.filterCounter + "from");
            var toEl   = document.getElementById(me.filterAreaID + me.filterCounter + "to");
            filter.setRowTokens(me.instanceName, rowKey, filter.betweenTokens(
                col, fromEl ? fromEl.value : "", toEl ? toEl.value : "", gt, lt
            ));
            return;
        }

        var valEl = document.getElementById(me.filterAreaID + me.filterCounter + "value");
        filter.setRowTokens(me.instanceName, rowKey, [
            { col: col, op: op, val: valEl ? valEl.value : "" }
        ]);
    };

    var updateValueArea = function() {
        // valueArea.innerHTML = "";
        // var op  = operatorSelect.value;
        // var col = getColumn();
        if (valueArea._qsPanel && valueArea._qsPanel.parentNode) {
            valueArea._qsPanel.parentNode.removeChild(valueArea._qsPanel);
            valueArea._qsPanel = null;
        }
        valueArea.innerHTML = "";
        var op  = operatorSelect.value;
        var col = getColumn();

        if (op === "=e") {
            applyFilter();
            return;
        }

        /* Between: two inputs. */
        if (op === "=bt") {
            var fromInput = document.createElement("input");
            fromInput.id = me.filterAreaID + me.filterCounter + "from";
            fromInput.className = "inputbox";
            fromInput.style.width = "80px";
            fromInput.addEventListener("change", applyFilter);

            var andSpan = document.createElement("span");
            andSpan.innerHTML = " and ";

            var toInput = document.createElement("input");
            toInput.id = me.filterAreaID + me.filterCounter + "to";
            toInput.className = "inputbox";
            toInput.style.width = "80px";
            toInput.addEventListener("change", applyFilter);

            valueArea.appendChild(fromInput);
            valueArea.appendChild(andSpan);
            valueArea.appendChild(toInput);
            if (filterDateRangeRegistry[col]) {
                var ph;
                ph = filterDatePlaceholder();
                fromInput.placeholder = ph;
                toInput.placeholder   = ph;
            }
            return;
        }

        /* Is in: pick from the known values. IBC: on a job order's pipeline,
         * offer the values that candidates in THIS pipeline actually have
         * (filterIsInRegistry) - the general list (e.g. the saved Sources
         * list) can miss typed-in values like "(none)". */
        var isPipeline = (typeof window.isPipelineFilterPage !== 'undefined' && window.isPipelineFilterPage === true);
        var dropOptions = (isPipeline && filterIsInRegistry[col] && filterIsInRegistry[col].length)
            ? filterIsInRegistry[col]
            : (filterDropDownRegistry[col] || null);
        if (dropOptions && dropOptions.length && op === "=in") {
            valueArea.appendChild(me.buildDropDownValueWidget(dropOptions, applyFilter));
            return;
        }

        // /* Everything else: a single typed value. */
        var input = document.createElement("input");
        input.id = me.filterAreaID + me.filterCounter + "value";
        input.className = "inputbox";
        input.style.width = "180px";
        input.addEventListener("change", applyFilter);
        valueArea.appendChild(input);
    };

    operatorSelect.addEventListener("change", updateValueArea);
    updateValueArea();

    filterDiv.style.float = "left";
    return filterDiv;
};


filter.NearZipCodeFilter = function(defaultValue, filterCounter, filterAreaID, selectableColumns, instanceName) {
    this.defaultValue = defaultValue;
    this.filterCounter = filterCounter;
    this.filterAreaID = filterAreaID;
    this.selectableColumns = selectableColumns;
    this.instanceName = instanceName;
}

filter.NearZipCodeFilter.prototype = Object.create(filter.Filter.prototype);

filter.NearZipCodeFilter.prototype.render = function() {
    var filterDiv = document.createElement("div");
    var selectColumn = this.createFieldSelect(this.defaultValue, this.filterAreaID, this.filterCounter, this.selectableColumns);
    selectColumn.addEventListener("change", this.createSelectAreaChangeHandler(
        selectColumn,
        this.filterCounter,
        this.filterAreaID,
        this.selectableColumns,
        this.instanceName
    ));
    filterDiv.appendChild(selectColumn);
    /* Zipcode input area */
    filterDiv.appendChild(this.createElement(
        "span",
        {
            id: this.filterAreaID + this.filterCounter + "zip1",
            innerHTML: "Zipcode:"
        }
    )); 
    var inputAreaChangeHandlerZip = function() {
        addColumnToFilter("filterArea" + this.instanceName, 
            getFilterColumnNameFromOptionValue(document.getElementById(this.filterAreaID+this.filterCounter+"columnName").value),
            document.getElementById(this.filterAreaID+this.filterCounter+"operator").value,
            document.getElementById(this.filterAreaID+this.filterCounter+"zipInput1").value + "," + document.getElementById(this.filterAreaID+this.filterCounter+"zipInput2").value
        );
    };
    filterDiv.appendChild(this.createElement(
        "input",
        {
            id: this.filterAreaID + this.filterCounter + "zipInput1",
            style: "width: 80px",
            className: "inputbox,",
            innerHTML: "Zipcode:"
        },
        {
            change: inputAreaChangeHandlerZip
        }
    ));
    filterDiv.appendChild(this.createElement(
        "span",
        {
            id: this.filterAreaID + this.filterCounter + "zip2",
            innerHTML: "Distance to Zipcode (Miles):"
        }
    ));
    filterDiv.appendChild(this.createElement(
        "input",
        {
            id: this.filterAreaID+this.filterCounter+"zipInput2",
            style: "width: 80px;",
            className: "inputbox,",
            innerHTML: "Zipcode:",
            value: "25"
        },
        {
            change: inputAreaChangeHandlerZip
        }
    ));
    return filterDiv;
}


filter.DropDownFilter = function(defaultValue, filterCounter, filterAreaID, selectableColumns, instanceName) {
    this.defaultValue = defaultValue;
    this.filterCounter = filterCounter;
    this.filterAreaID = filterAreaID;
    this.selectableColumns = selectableColumns;
    this.instanceName = instanceName;
}

filter.DropDownFilter.prototype = Object.create(filter.Filter.prototype);


filter.DropDownFilter.prototype.render = function() {
    var me = this;
    var columnName = getFilterColumnNameFromOptionValue(this.defaultValue);
    var filterDiv = document.createElement("div");

    var selectColumn = this.createFieldSelect(this.defaultValue, this.filterAreaID, this.filterCounter, this.selectableColumns);
    selectColumn.addEventListener("change", this.createSelectAreaChangeHandler(
        selectColumn, this.filterCounter, this.filterAreaID, this.selectableColumns, this.instanceName
    ));
    filterDiv.appendChild(selectColumn);

    var operatorSelect = this.createElement("select", {
        id: this.filterAreaID + this.filterCounter + "operator",
        className: "inputbox",
        style: "width: 120px"
    });

    var isPipeline = (typeof window.isPipelineFilterPage !== 'undefined' && window.isPipelineFilterPage === true);
    if (isPipeline) {
        operatorSelect.appendChild(this.createOption("=in", "is in"));
    } else {
        operatorSelect.appendChild(this.createOption("==", "is in"));
    }
    operatorSelect.appendChild(this.createOption("=e", "is empty"));

    filterDiv.appendChild(operatorSelect);

    var valueArea = document.createElement("div");
    valueArea.style.cssText = "display:inline-block; vertical-align:middle;";
    filterDiv.appendChild(valueArea);

    function buildValueWidget(options, onSelect) {
        var select = document.createElement("select");
        select.id = me.filterAreaID + me.filterCounter + "value";
        select.className = "inputbox";
        select.style.width = "220px";

        var placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = "-- Select --";
        select.appendChild(placeholder);

        for (var i = 0; i < options.length; i++) {
            var opt = document.createElement("option");
            opt.value = options[i].value;
            opt.textContent = options[i].label;
            select.appendChild(opt);
        }

        select.addEventListener("change", onSelect);
        return select;
    }

    function updateValueArea() {
        valueArea.innerHTML = "";
        var op = operatorSelect.value;
        if (op === "=e") {
            applyDropDownFilter(me.filterAreaID, me.filterCounter, me.instanceName, columnName);
            return;
        }
        var options = op === "=in"
            ? (filterIsInRegistry[columnName] || [])
            : (filterDropDownRegistry[columnName] || []);
        valueArea.appendChild(buildValueWidget(options, function() {
            applyDropDownFilter(me.filterAreaID, me.filterCounter, me.instanceName, columnName);
        }));
    }

    operatorSelect.addEventListener("change", function() { updateValueArea(); });
    updateValueArea();

    filterDiv.style.float = "left";
    return filterDiv;
}


function applyDropDownFilter(filterAreaID, filterCounter, instanceName, columnName) {
    var op = document.getElementById(filterAreaID + filterCounter + "operator").value;
    var valEl = document.getElementById(filterAreaID + filterCounter + "value");

    /* IBC: only this row's value is replaced, so a second row on the same
     * column adds another filter (OR) instead of overwriting the first. */
    filter.setRowTokens(instanceName, filter.rowKey(filterAreaID, filterCounter), [
        { col: columnName, op: op, val: (op === "=e") ? "" : (valEl ? valEl.value : "") }
    ]);
}

filter.DateRangeFilter = function(defaultValue, filterCounter, filterAreaID, selectableColumns, instanceName) {
    this.defaultValue = defaultValue;
    this.filterCounter = filterCounter;
    this.filterAreaID = filterAreaID;
    this.selectableColumns = selectableColumns;
    this.instanceName = instanceName;
}
filter.DateRangeFilter.prototype = Object.create(filter.Filter.prototype);

filter.DateRangeFilter.prototype.render = function() {
    var me = this;
    var filterDiv = document.createElement("div");

    var selectColumn = this.createFieldSelect(this.defaultValue, this.filterAreaID, this.filterCounter, this.selectableColumns);
    selectColumn.addEventListener("change", this.createSelectAreaChangeHandler(
        selectColumn, this.filterCounter, this.filterAreaID, this.selectableColumns, this.instanceName
    ));
    filterDiv.appendChild(selectColumn);

    var operatorSelect = this.createElement("select", {
        id: this.filterAreaID + this.filterCounter + "operator",
        className: "inputbox",
        style: "width: 120px"
    });
    operatorSelect.appendChild(this.createOption("between", "is between"));
    operatorSelect.appendChild(this.createOption("==",     "is equal to"));
    operatorSelect.appendChild(this.createOption("=>",     "is after"));
    operatorSelect.appendChild(this.createOption("=<",     "is before"));
    operatorSelect.appendChild(this.createOption("=e", "is empty"));
    filterDiv.appendChild(operatorSelect);

    var ph;
                    ph = filterDatePlaceholder();

    var singleInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "value",
        className: "inputbox", type: "text",
        placeholder: ph, title: ph + " or YYYY-MM-DD", style: "width: 80px;"
    });
    filterDiv.appendChild(singleInput);

    var rangeSpan = this.createElement("span", {
        id: this.filterAreaID + this.filterCounter + "range",
        style: "display:none;"
    });
    var fromInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "from",
        className: "inputbox", type: "text",
        placeholder: ph, title: ph + " or YYYY-MM-DD", style: "width: 80px;"
    });
    var toInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "to",
        className: "inputbox", type: "text",
        placeholder: ph, title: ph + " or YYYY-MM-DD", style: "width: 80px;"
    });
    rangeSpan.appendChild(this.createElement("span", { innerHTML: " " }));
    rangeSpan.appendChild(fromInput);
    rangeSpan.appendChild(this.createElement("span", { innerHTML: " and " }));
    rangeSpan.appendChild(toInput);
    filterDiv.appendChild(rangeSpan);


var getColumn = function() { return getFilterColumnNameFromOptionValue(selectColumn.value); };
    var applyFilter = function() {
        applyDateRangeFilter(me.filterAreaID, me.filterCounter, me.instanceName, getColumn());
    };

var updateHandler = function() {
    var op     = document.getElementById(me.filterAreaID + me.filterCounter + "operator").value;
    var single = document.getElementById(me.filterAreaID + me.filterCounter + "value");
    var range  = document.getElementById(me.filterAreaID + me.filterCounter + "range");
    if (op === "between") {
        single.style.display = "none";
        range.style.display  = "";
    } else if (op === "=e") {
        single.style.display = "none";
        range.style.display  = "none";
    } else {
        single.style.display = "";
        range.style.display  = "none";
    }
    applyFilter();
};

    var previousColumn = getFilterColumnNameFromOptionValue(selectColumn.value);
selectColumn.addEventListener("change", function() {
    applyDateRangeFilter(me.filterAreaID, me.filterCounter, me.instanceName, previousColumn);
    previousColumn = getFilterColumnNameFromOptionValue(selectColumn.value);
    applyFilter();
});

    operatorSelect.addEventListener("change", updateHandler);
    singleInput.addEventListener("change", applyFilter);
    fromInput.addEventListener("change",   applyFilter);
    toInput.addEventListener("change",     applyFilter);
    setTimeout(updateHandler, 0);

    filterDiv.style.float = "left";
    return filterDiv;
};

function applyDateRangeFilter(filterAreaID, filterCounter, instanceName, columnName) {
    var op = document.getElementById(filterAreaID + filterCounter + "operator").value;
    var opMap = { "=>": "=d>", "=<": "=d<", "==": "==" };
    var tokens = [];

    if (op === "between") {
        var from = document.getElementById(filterAreaID + filterCounter + "from").value.trim();
        var to   = document.getElementById(filterAreaID + filterCounter + "to").value.trim();
        tokens = filter.betweenTokens(columnName, from, to, "=d>", "=d<");
    } else if (opMap[op]) {
        var val = document.getElementById(filterAreaID + filterCounter + "value").value.trim();
        tokens.push({ col: columnName, op: opMap[op], val: val });
    } else if (op === "=e") {
        tokens.push({ col: columnName, op: "=e", val: "" });
    }

    /* IBC: replaces only this row's dates (see filter.setRowTokens()). */
    filter.setRowTokens(instanceName, filter.rowKey(filterAreaID, filterCounter), tokens);
}


filter.RangeFilter = function(defaultValue, filterCounter, filterAreaID, selectableColumns, instanceName) {
    this.defaultValue = defaultValue;
    this.filterCounter = filterCounter;
    this.filterAreaID = filterAreaID;
    this.selectableColumns = selectableColumns;
    this.instanceName = instanceName;
}

filter.RangeFilter.prototype = Object.create(filter.Filter.prototype);

filter.RangeFilter.prototype.render = function() {
    var me = this;
    var filterDiv = document.createElement("div");

    var selectColumn = this.createFieldSelect(this.defaultValue, this.filterAreaID, this.filterCounter, this.selectableColumns);
    selectColumn.addEventListener("change", this.createSelectAreaChangeHandler(
        selectColumn, this.filterCounter, this.filterAreaID, this.selectableColumns, this.instanceName
    ));
    filterDiv.appendChild(selectColumn);

    var operatorSelect = this.createElement("select", {
        id: this.filterAreaID + this.filterCounter + "operator",
        className: "inputbox",
        style: "width: 120px"
    });
    operatorSelect.appendChild(this.createOption("between", "is between"));
    operatorSelect.appendChild(this.createOption("==",      "is equal to"));
    operatorSelect.appendChild(this.createOption("=>",      "is greater than"));
    operatorSelect.appendChild(this.createOption("=<",      "is less than"));
    operatorSelect.appendChild(this.createOption("=e", "is empty"));
    filterDiv.appendChild(operatorSelect);

    var singleInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "value",
        className: "inputbox",
        type: "text",
        style: "width: 80px;"
    });
    filterDiv.appendChild(singleInput);

    var rangeSpan = this.createElement("span", {
        id: this.filterAreaID + this.filterCounter + "range",
        style: "display:none;"
    });
    var fromInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "from",
        className: "inputbox",
        type: "number",
        style: "width: 80px;"
    });
    var toInput = this.createElement("input", {
        id: this.filterAreaID + this.filterCounter + "to",
        className: "inputbox",
        type: "number",
        style: "width: 80px;"
    });
    rangeSpan.appendChild(fromInput);
    rangeSpan.appendChild(this.createElement("span", { innerHTML: " and " }));
    rangeSpan.appendChild(toInput);
    filterDiv.appendChild(rangeSpan);

   var getColumn = function() { return getFilterColumnNameFromOptionValue(selectColumn.value); };
    var applyFilter = function() {
        applyRangeFilter(me.filterAreaID, me.filterCounter, me.instanceName, getColumn());
    };

    var updateHandler = function() {
        var op     = document.getElementById(me.filterAreaID + me.filterCounter + "operator").value;
        var single = document.getElementById(me.filterAreaID + me.filterCounter + "value");
        var range  = document.getElementById(me.filterAreaID + me.filterCounter + "range");
        if (op === "between") {
            single.style.display = "none";
            range.style.display  = "";
        } else if (op === "=e") {
            single.style.display = "none";
            range.style.display  = "none";
        } else {
            single.style.display = "";
            range.style.display  = "none";
        }
        applyFilter();
    };

var previousColumn = getFilterColumnNameFromOptionValue(selectColumn.value);

selectColumn.addEventListener("change", function() {
    applyRangeFilter(me.filterAreaID, me.filterCounter, me.instanceName, previousColumn);
    previousColumn = getFilterColumnNameFromOptionValue(selectColumn.value);
    applyFilter();
});


    operatorSelect.addEventListener("change", updateHandler);
    singleInput.addEventListener("change", applyFilter);
    fromInput.addEventListener("change",   applyFilter);
    toInput.addEventListener("change",     applyFilter);
    setTimeout(updateHandler, 0);

    filterDiv.style.float = "left";
    return filterDiv;
};

function filterDatePlaceholder() {
    var f = (typeof window.CATSUserDateFormat !== 'undefined') ? window.CATSUserDateFormat : 'MM-DD-YY';
    return f.toLowerCase();   // "dd-mm-yy", "mm-dd-yy" or "yyyy-mm-dd"
}

function applyRangeFilter(filterAreaID, filterCounter, instanceName, columnName) {
    var op = document.getElementById(filterAreaID + filterCounter + "operator").value;
    var tokens = [];

    if (op === "between") {
        var from = document.getElementById(filterAreaID + filterCounter + "from").value;
        var to   = document.getElementById(filterAreaID + filterCounter + "to").value;
        tokens = filter.betweenTokens(columnName, from, to, "=>", "=<");
    } else if (op === "==" || op === "=>" || op === "=<") {
        var val = document.getElementById(filterAreaID + filterCounter + "value").value;
        tokens.push({ col: columnName, op: op, val: val });
    } else if (op === "=e") {
        tokens.push({ col: columnName, op: "=e", val: "" });
    }

    /* IBC: replaces only this row's values (see filter.setRowTokens()). */
    filter.setRowTokens(instanceName, filter.rowKey(filterAreaID, filterCounter), tokens);
}