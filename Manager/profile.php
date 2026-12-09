<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<?php if ($generate && !$error): ?>
    <div class="report-section">
        <h2><?= htmlspecialchars($reportTitle) ?></h2>

        <?php if ($dateFrom || $dateTo): ?>
            <p class="report-info">
                Report period:
                <?= $dateFrom ? htmlspecialchars($dateFrom) : "Beginning" ?>
                to
                <?= $dateTo ? htmlspecialchars($dateTo) : "Present" ?>
            </p>
        <?php endif; ?>

        <p class="report-count">
            Total Records: <?= count($reportRows) ?>
        </p>

        <?php if ($reportNote): ?>
            <p class="report-info">
                <?= htmlspecialchars($reportNote) ?>
            </p>
        <?php endif; ?>

        <div class="report-actions no-print">
            <form method="GET">
                <input type="hidden" name="report_type" value="<?= htmlspecialchars($reportType) ?>">
                <input type="hidden" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>">
                <input type="hidden" name="date_to" value="<?= htmlspecialchars($dateTo) ?>">
                <input type="hidden" name="generate" value="1">
                <button type="submit" name="export" value="1" class="report-button export-button">
                    Export CSV
                </button>
            </form>

            <button type="button" onclick="window.print()" class="report-button print-button">
                Print Report
            </button>
        </div>

        <?php if (count($reportRows) > 0): ?>
            <div class="table-wrap">
                <table class="report-table">
                    <thead>
                        <tr>
                            <?php foreach ($columns as $label): ?>
                                <th><?= htmlspecialchars($label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($reportRows as $row): ?>
                            <tr>
                                <?php foreach ($columns as $key => $label): ?>
                                    <td>
                                        <?= htmlspecialchars(
                                            $row[$key] === null
                                                ? "N/A"
                                                : (string)$row[$key]
                                        ) ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty">No records found for the selected report.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . "/includes/footer.php"; ?>