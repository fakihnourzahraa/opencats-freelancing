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
                        <?php echo((int) $this->overallAcceptanceRate['candidatesCount']); ?> pipeline entries)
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
                            <input type="hidden" name="dateRangeValue" id="dateRangeValue" value="<?php echo(htmlspecialchars($this->selectedFilters['dateRangeValue'])); ?>" />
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
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateModifiedFrom">Date Modified From</label>
                            <input type="date" name="dateModifiedFrom" id="dateModifiedFrom" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateModifiedFrom'])); ?>" />
                        </div>
                        <div class="col-auto">
                            <label class="form-label small mb-0" for="dateModifiedTo">Date Modified To</label>
                            <input type="date" name="dateModifiedTo" id="dateModifiedTo" class="form-control form-control-sm" value="<?php echo(htmlspecialchars($this->selectedFilters['dateModifiedTo'])); ?>" />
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
                        var allRoles      = <?php echo(json_encode($this->filterOptions['allJobOrders'])); ?>;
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

                    (function () {
                        var years    = <?php echo(json_encode(!empty($this->filterOptions['dateModifiedPeriods']['years'])    ? $this->filterOptions['dateModifiedPeriods']['years']    : array())); ?>;
                        var quarters = <?php echo(json_encode(!empty($this->filterOptions['dateModifiedPeriods']['quarters']) ? $this->filterOptions['dateModifiedPeriods']['quarters'] : array())); ?>;
                        var months   = <?php echo(json_encode(!empty($this->filterOptions['dateModifiedPeriods']['months'])   ? $this->filterOptions['dateModifiedPeriods']['months']   : array())); ?>;
                        var initialValue = <?php echo(json_encode($this->selectedFilters['dateRangeValue'])); ?>;

                        var yearSelect    = document.getElementById('dateRangeYear');
                        var quarterSelect = document.getElementById('dateRangeQuarter');
                        var monthSelect   = document.getElementById('dateRangeMonth');
                        var hiddenInput   = document.getElementById('dateRangeValue');

                        function extractYear(value) {
                            var m = value.match(/^(?:year|quarter|month):(\d{4})/);
                            return m ? m[1] : null;
                        }
                        function quarterOfMonth(value) {
                            var m = value.match(/^month:\d{4}-(\d{2})$/);
                            return m ? (Math.floor((parseInt(m[1], 10) - 1) / 3) + 1) : null;
                        }
                        function quarterNum(value) {
                            var m = value.match(/^quarter:\d{4}-Q([1-4])$/);
                            return m ? parseInt(m[1], 10) : null;
                        }

                        function fillSelect(select, options, placeholderLabel) {
                            select.innerHTML = '';
                            var placeholder = document.createElement('option');
                            placeholder.value = '';
                            placeholder.textContent = placeholderLabel;
                            select.appendChild(placeholder);
                            options.forEach(function (period) {
                                var o = document.createElement('option');
                                o.value = period.value;
                                o.textContent = period.label;
                                select.appendChild(o);
                            });
                        }

                        function populateQuarters(year) {
                            var filtered = quarters.filter(function (q) { return extractYear(q.value) === year; });
                            fillSelect(quarterSelect, filtered, 'All year');
                            quarterSelect.style.display = filtered.length ? '' : 'none';
                            monthSelect.style.display = 'none';
                            monthSelect.innerHTML = '';
                        }

                        function populateMonths(year, qNum) {
                            var filtered = months.filter(function (mo) {
                                return extractYear(mo.value) === year && quarterOfMonth(mo.value) === qNum;
                            });
                            fillSelect(monthSelect, filtered, 'All quarter');
                            monthSelect.style.display = filtered.length ? '' : 'none';
                        }

                        function updateHidden() {
                            if (monthSelect.style.display !== 'none' && monthSelect.value) {
                                hiddenInput.value = monthSelect.value;
                            } else if (quarterSelect.style.display !== 'none' && quarterSelect.value) {
                                hiddenInput.value = quarterSelect.value;
                            } else if (yearSelect.value) {
                                hiddenInput.value = yearSelect.value;
                            } else {
                                hiddenInput.value = '';
                            }
                        }

                        fillSelect(yearSelect, years, 'All time');

                        yearSelect.addEventListener('change', function () {
                            quarterSelect.style.display = 'none';
                            monthSelect.style.display = 'none';
                            quarterSelect.innerHTML = '';
                            monthSelect.innerHTML = '';
                            if (yearSelect.value) {
                                populateQuarters(extractYear(yearSelect.value));
                            }
                            updateHidden();
                        });

                        quarterSelect.addEventListener('change', function () {
                            monthSelect.style.display = 'none';
                            monthSelect.innerHTML = '';
                            if (quarterSelect.value) {
                                populateMonths(extractYear(quarterSelect.value), quarterNum(quarterSelect.value));
                            }
                            updateHidden();
                        });

                        monthSelect.addEventListener('change', updateHidden);

                        /* Restore the current filter (deepest level first) after a page reload. */
                        if (initialValue) {
                            var year = extractYear(initialValue);
                            if (year) {
                                yearSelect.value = 'year:' + year;
                                populateQuarters(year);

                                if (/^quarter:/.test(initialValue)) {
                                    quarterSelect.value = initialValue;
                                    populateMonths(year, quarterNum(initialValue));
                                } else if (/^month:/.test(initialValue)) {
                                    var qNum = quarterOfMonth(initialValue);
                                    quarterSelect.value = 'quarter:' + year + '-Q' + qNum;
                                    populateMonths(year, qNum);
                                    monthSelect.value = initialValue;
                                }
                            }
                        }

                        updateHidden();
                    })();
/* Half-filled date ranges: leave both dates out of the URL */
                    (function () {
                        var form = document.getElementById('dateAvailableFrom').form;
                        var pairs = [
                            ['dateAvailableFrom', 'dateAvailableTo'],
                            ['dateModifiedFrom',  'dateModifiedTo']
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
                    <div class="card-header py-1 px-2 fw-semibold">Recruitment Conversion</div>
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
                                        <a href="<?php echo(CATSUtility::getIndexName()); ?>?m=recruitmentanalytics&amp;a=funnel<?php if ($this->selectedFilters['companyID'] !== null): ?>&amp;companyID=<?php echo((int) $this->selectedFilters['companyID']); ?><?php endif; ?>&amp;jobOrderID=<?php echo((int) $data['jobOrderID']); ?>"><?php echo(htmlspecialchars($data['role'])); ?></a>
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