<?php /* Recruitment Analytics Funnel (Chart.js version) */ ?>
<?php TemplateUtility::printHeader('Recruitment Analytics', array('js/chartjs/chart.umd.min.js', 'js/charts.js', 'js/recruitmentAnalyticsCharts.js')); ?>
<?php TemplateUtility::printHeaderBlock(); ?>
<?php TemplateUtility::printTabs($this->active); ?>
<?php TemplateUtility::printQuickSearch(); ?>

<main id="main" class="container-fluid py-2">
    <div id="contents">
        <h2 class="h4 mb-3">Recruitment Analytics</h2>

        <!-- Overview -->
        <div class="row g-2 mb-3">
            <div class="col-6 col-lg-3">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="fs-4 fw-bold"><?php echo(number_format($this->candidatesCount)); ?></div>
                    <div class="small text-body-secondary">Candidates</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="fs-4 fw-bold">
                        <?php echo($this->timeToHire['averageDays'] !== null ? number_format($this->timeToHire['averageDays'], 1) : 'NA'); ?>
                    </div>
                    <div class="small text-body-secondary">Avg. Days to Hire (<?php echo((int) $this->timeToHire['hiredCount']); ?> hired)</div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="fs-4 fw-bold">
                        <?php echo($this->overallAcceptanceRate['rate'] !== null ? number_format($this->overallAcceptanceRate['rate'], 1) . '%' : 'NA'); ?>
                    </div>
                    <div class="small text-body-secondary">
                        Overall Acceptance Rate
                        (<?php echo((int) $this->overallAcceptanceRate['placedCount']); ?> placed of
                        <?php echo((int) $this->overallAcceptanceRate['candidatesCount']); ?> candidates)
                    </div>
                </div></div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card h-100"><div class="card-body py-2">
                    <div class="fs-4 fw-bold">
                        <?php echo($this->offerAcceptanceRate['rate'] !== null ? number_format($this->offerAcceptanceRate['rate'], 1) . '%' : 'NA'); ?>
                    </div>
                    <div class="small text-body-secondary">
                        Offer Acceptance Rate
                        (<?php echo((int) $this->offerAcceptanceRate['placedCount']); ?> placed,
                        <?php echo((int) $this->offerAcceptanceRate['declinedCount']); ?> declined)
                    </div>
                </div></div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-3">
            <div class="card-header py-1 px-2 fw-semibold">Filters</div>
            <div class="card-body p-2">
                <form method="get" action="<?php echo(CATSUtility::getIndexName()); ?>">
                    <input type="hidden" name="m" value="recruitmentanalytics" />
                    <input type="hidden" name="a" value="funnel" />

                    <div class="row g-2">
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateRangeYear">Time Period</label>
                            <div class="d-flex gap-1">
                                <select id="dateRangeYear" class="form-select form-select-sm"></select>
                                <select id="dateRangeQuarter" class="form-select form-select-sm" style="display:none;"></select>
                                <select id="dateRangeMonth" class="form-select form-select-sm" style="display:none;"></select>
                            </div>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateFrom">Date From</label>
                            <input type="date" name="dateFrom" id="dateFrom" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateFrom'])); ?>" />
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateTo">Date To</label>
                            <input type="date" name="dateTo" id="dateTo" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateTo'])); ?>" />
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterOwner">Owner</label>
                            <select name="owner" id="filterOwner" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['owners'] as $owner): ?>
                                <option value="<?php echo(htmlspecialchars($owner)); ?>"<?php echo($this->selectedFilters['owner'] === $owner ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($owner)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterCompany">Company</label>
                            <select name="companyID" id="filterCompany" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['companies'] as $companyID => $companyName): ?>
                                <option value="<?php echo((int) $companyID); ?>"<?php echo(((int) $this->selectedFilters['companyID'] === (int) $companyID) ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($companyName)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterRole">Role</label>
                            <select name="jobOrderID" id="filterRole" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['jobOrders'] as $jobOrderID => $title): ?>
                                <option value="<?php echo((int) $jobOrderID); ?>"<?php echo(((int) $this->selectedFilters['jobOrderID'] === (int) $jobOrderID) ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($title)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterCareerLevel">Career Level</label>
                            <select name="careerLevel" id="filterCareerLevel" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['careerLevels'] as $careerLevel): ?>
                                <option value="<?php echo(htmlspecialchars($careerLevel)); ?>"<?php echo($this->selectedFilters['careerLevel'] === $careerLevel ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($careerLevel)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterSource">Source</label>
                            <select name="source" id="filterSource" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['sources'] as $source): ?>
                                <option value="<?php echo(htmlspecialchars($source)); ?>"<?php echo($this->selectedFilters['source'] === $source ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($source)); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="filterStatus">Status</label>
                            <select name="status" id="filterStatus" class="form-select form-select-sm">
                                <option value="">All</option>
                                <?php foreach ($this->filterOptions['statuses'] as $statusRow): ?>
                                <option value="<?php echo(htmlspecialchars($statusRow['status'])); ?>"<?php echo($this->selectedFilters['status'] === $statusRow['status'] ? ' selected="selected"' : ''); ?>><?php echo(htmlspecialchars($statusRow['status'])); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mt-1">
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateAvailableFrom">Date Available From</label>
                            <input type="date" name="dateAvailableFrom" id="dateAvailableFrom" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateAvailableFrom'])); ?>" />
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateAvailableTo">Date Available To</label>
                            <input type="date" name="dateAvailableTo" id="dateAvailableTo" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateAvailableTo'])); ?>" />
                        </div>
                    </div>

                    <div class="mt-2">
                        <button type="submit" class="btn btn-sm btn-primary">Apply Filters</button>
                        <a href="<?php echo(CATSUtility::getIndexName()); ?>?m=recruitmentanalytics&amp;a=funnel" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
                    </div>

                    <script>
                    /* Rebuild the Role list as soon as Company changes, so it
                     * only offers that company's roles. The results still only
                     * change when Apply Filters is clicked. */
                    (function () {
                        var allRoles      = <?php echo(json_encode($this->filterOptions['allJobOrders'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>;
                        var companySelect = document.getElementById('filterCompany');
                        var roleSelect    = document.getElementById('filterRole');

                        companySelect.addEventListener('change', function () {
                            var companyID = companySelect.value;
                            var previous  = roleSelect.value;

                            roleSelect.innerHTML = '';
                            var all = document.createElement('option');
                            all.value = '';
                            all.textContent = 'All';
                            roleSelect.appendChild(all);

                            allRoles.forEach(function (role) {
                                if (companyID !== '' && String(role.companyID) !== companyID) return;
                                var o = document.createElement('option');
                                o.value = role.id;
                                o.textContent = role.title;
                                roleSelect.appendChild(o);
                            });

                            /* Keep the chosen role only if it belongs to the new company. */
                            roleSelect.value = previous;
                            if (roleSelect.value !== previous) roleSelect.value = '';
                        });
                    })();

                    /* Time Period: year > quarter > month shortcuts that fill
                     * Date From / Date To. Only the two dates are sent; the
                     * shortcut is rebuilt from them when the page loads. */
                    (function () {
                        var periods = <?php echo(json_encode(!empty($this->filterOptions['periods']) ? $this->filterOptions['periods'] : array(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>;

                        var yearSelect    = document.getElementById('dateRangeYear');
                        var quarterSelect = document.getElementById('dateRangeQuarter');
                        var monthSelect   = document.getElementById('dateRangeMonth');
                        var fromInput     = document.getElementById('dateFrom');
                        var toInput       = document.getElementById('dateTo');

                        function fillSelect(select, items, placeholderLabel) {
                            select.innerHTML = '';
                            var placeholder = document.createElement('option');
                            placeholder.value = '';
                            placeholder.textContent = placeholderLabel;
                            select.appendChild(placeholder);
                            items.forEach(function (period, index) {
                                var o = document.createElement('option');
                                o.value = String(index);
                                o.textContent = period.label;
                                select.appendChild(o);
                            });
                        }

                        function picked(select, items) {
                            return (select.value === '' || !items) ? null : items[parseInt(select.value, 10)];
                        }
                        function pickedYear()    { return picked(yearSelect, periods); }
                        function pickedQuarter() { var y = pickedYear();    return y ? picked(quarterSelect, y.quarters) : null; }
                        function pickedMonth()   { var q = pickedQuarter(); return q ? picked(monthSelect, q.months) : null; }

                        function hide(select) {
                            select.style.display = 'none';
                            select.innerHTML = '';
                        }

                        function showQuarters() {
                            var y = pickedYear();
                            hide(monthSelect);
                            if (y && y.quarters.length) {
                                fillSelect(quarterSelect, y.quarters, 'All year');
                                quarterSelect.style.display = '';
                            } else {
                                hide(quarterSelect);
                            }
                        }

                        function showMonths() {
                            var q = pickedQuarter();
                            if (q && q.months.length) {
                                fillSelect(monthSelect, q.months, 'All quarter');
                                monthSelect.style.display = '';
                            } else {
                                hide(monthSelect);
                            }
                        }

                        /* The deepest level picked decides the dates. */
                        function applyPeriod() {
                            var p = pickedMonth() || pickedQuarter() || pickedYear();
                            fromInput.value = p ? p.from : '';
                            toInput.value   = p ? p.to : '';
                        }

                        /* Show the shortcut that matches the dates exactly,
                         * or "All time" when the dates are typed by hand. */
                        function syncFromDates() {
                            var f = fromInput.value, t = toInput.value;
                            yearSelect.value = '';
                            showQuarters();
                            hide(quarterSelect);
                            if (!f || !t) return;

                            for (var yi = 0; yi < periods.length; yi++) {
                                var y = periods[yi];
                                if (f < y.from || t > y.to) continue;
                                yearSelect.value = String(yi);
                                showQuarters();
                                if (y.from === f && y.to === t) return;

                                for (var qi = 0; qi < y.quarters.length; qi++) {
                                    var q = y.quarters[qi];
                                    if (f < q.from || t > q.to) continue;
                                    quarterSelect.value = String(qi);
                                    showMonths();
                                    if (q.from === f && q.to === t) return;

                                    for (var mi = 0; mi < q.months.length; mi++) {
                                        if (q.months[mi].from === f && q.months[mi].to === t) {
                                            monthSelect.value = String(mi);
                                            return;
                                        }
                                    }
                                }
                                break;
                            }

                            /* No exact match: don't let the shortcut suggest one. */
                            yearSelect.value = '';
                            hide(quarterSelect);
                            hide(monthSelect);
                        }

                        fillSelect(yearSelect, periods, 'All time');

                        yearSelect.addEventListener('change', function () { showQuarters(); applyPeriod(); });
                        quarterSelect.addEventListener('change', function () { showMonths(); applyPeriod(); });
                        monthSelect.addEventListener('change', applyPeriod);
                        fromInput.addEventListener('change', syncFromDates);
                        toInput.addEventListener('change', syncFromDates);

                        syncFromDates();
                    })();
/* Half-filled date ranges: leave both dates out of the URL */
                    (function () {
                        var form = document.getElementById('dateAvailableFrom').form;
                        var pairs = [
                            ['dateAvailableFrom', 'dateAvailableTo'],
                            ['dateFrom',          'dateTo']
                        ];

                        form.addEventListener('submit', function () {
                            pairs.forEach(function (p) {
                                var f = document.getElementById(p[0]);
                                var t = document.getElementById(p[1]);
                                if (!f.value || !t.value) {
                                    f.value = '';
                                    t.value = '';
                                    f.disabled = true;   // disabled fields aren't sent in the URL
                                    t.disabled = true;
                                }
                            });
                        });

                        // Re-enable the fields if the user comes back with the Back button
                        window.addEventListener('pageshow', function () {
                            pairs.forEach(function (p) {
                                document.getElementById(p[0]).disabled = false;
                                document.getElementById(p[1]).disabled = false;
                            });
                        });
                    })();
                    </script>
                </form>
            </div>
        </div>

        <!-- Charts -->
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header py-1 px-2 fw-semibold">Recruitment Funnel</div>
                    <div class="card-body p-2">
                        <?php echo($this->funnelChartHTML); ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header py-1 px-2 fw-semibold">Time in Stage</div>
                    <div class="card-body p-2">
                        <?php echo($this->timeInStageChartHTML); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tables -->
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header py-1 px-2 fw-semibold">Applications by Role</div>
                    <div class="card-body p-2">
                        <?php if (!count($this->applicationsByRole)): ?>
                            <p class="small mb-0">No pipeline entries match the current filters.</p>
                        <?php else: ?>
                        <?php
                            $applicationsTotal = 0;
                            foreach ($this->applicationsByRole as $data)
                            {
                                $applicationsTotal += $data['count'];
                            }
                        ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Role</th>
                                    <th scope="col" class="text-end">Applications</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($this->applicationsByRole as $data): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo(CATSUtility::getIndexName()); ?>?m=recruitmentanalytics&amp;a=funnel<?php if ($this->selectedFilters['companyID'] !== null): ?>&amp;companyID=<?php echo((int) $this->selectedFilters['companyID']); ?><?php endif; ?>&amp;jobOrderID=<?php echo((int) $data['jobOrderID']); ?><?php if ($this->selectedFilters['dateFrom'] !== '' && $this->selectedFilters['dateTo'] !== ''): ?>&amp;dateFrom=<?php echo(urlencode($this->selectedFilters['dateFrom'])); ?>&amp;dateTo=<?php echo(urlencode($this->selectedFilters['dateTo'])); ?><?php endif; ?>"><?php echo(htmlspecialchars($data['role'])); ?></a>
                                    </td>
                                    <td class="text-end"><?php echo((int) $data['count']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-end"><?php echo((int) $applicationsTotal); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header py-1 px-2 fw-semibold">Source of Hire</div>
                    <div class="card-body p-2">
                        <?php if (!count($this->sourceOfHire)): ?>
                            <p class="small mb-0">No placed candidates yet.</p>
                        <?php else: ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Source</th>
                                    <th scope="col" class="text-end">Hires</th>
                                    <th scope="col" class="text-end">% of Hires</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($this->sourceOfHire as $data): ?>
                                <tr>
                                    <td><?php echo(htmlspecialchars($data['source'])); ?></td>
                                    <td class="text-end"><?php echo((int) $data['hiredCount']); ?></td>
                                    <td class="text-end"><?php echo($data['percentOfHires'] !== null ? number_format($data['percentOfHires'], 1) . '%' : 'NA'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header py-1 px-2 fw-semibold">Funnel Effectiveness</div>
                    <div class="card-body p-2">
                        <?php if (!count($this->funnelEffectiveness)): ?>
                            <p class="small mb-0">No funnel data yet.</p>
                        <?php else: ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Stage</th>
                                    <th scope="col" class="text-end">Candidates</th>
                                    <th scope="col" class="text-end">Conversion from Previous</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($this->funnelEffectiveness as $data): ?>
                                <tr>
                                    <td><?php echo(htmlspecialchars($data['stage'])); ?></td>
                                    <td class="text-end"><?php echo((int) $data['count']); ?></td>
                                    <td class="text-end"><?php echo($data['conversionRate'] !== null ? number_format($data['conversionRate'], 1) . '%' : 'NA'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php TemplateUtility::printFooter(); ?>