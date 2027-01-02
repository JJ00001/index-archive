<?php

$accession = '0001410368-26-039490';
$ivv = '0000000000-26-000001';

return [
    'FUND_REPORTED_INFO' => [
        ['ACCESSION_NUMBER', 'SERIES_NAME', 'SERIES_ID'],
        [$ivv, 'iShares Core S&P 500 ETF', 'S000004310'],
        [$accession, 'iShares MSCI World ETF', 'S000035395'],
    ],
    'SUBMISSION' => [
        ['ACCESSION_NUMBER', 'FILING_DATE', 'SUB_TYPE', 'REPORT_ENDING_PERIOD', 'REPORT_DATE'],
        [$accession, '23-APR-2026', 'NPORT-P', '31-AUG-2026', '28-FEB-2026'],
        [$ivv, '25-MAY-2026', 'NPORT-P', '31-MAR-2026', '31-MAR-2026'],
    ],
    'FUND_REPORTED_HOLDING' => [
        ['ACCESSION_NUMBER', 'HOLDING_ID', 'ISSUER_NAME', 'PERCENTAGE', 'ASSET_CAT', 'PAYOFF_PROFILE', 'CURRENCY_CODE'],
        [$accession, '167714349', 'Apple Inc', '4.583218266946', 'EC', 'Long', 'USD'],
        [$accession, '167712935', 'CONTRA CYBERARK SOFTWA', '.002657882751', 'EC', 'Long', 'USD'],
        [$accession, '3', 'Volkswagen AG', '.027302119705', 'EP', 'Long', 'EUR'],
        [$accession, '4', 'Short-term investment', '1', 'STIV', 'Long', 'USD'],
        [$accession, '5', 'Debt', '2', 'DE', 'Long', 'USD'],
        [$ivv, '6', 'Apple, Inc.', '6.5', 'EC', 'Long', 'USD'],
    ],
    'IDENTIFIERS' => [
        ['HOLDING_ID', 'IDENTIFIER_ISIN', 'OTHER_IDENTIFIER'],
        ['3', 'DE0007664039', ''],
        ['167712935', '', 'BYDYZYG98'],
        ['167714349', 'US0378331005', ''],
        ['167714349', 'N/A', ''],
        ['6', 'US0378331005', ''],
    ],
];
