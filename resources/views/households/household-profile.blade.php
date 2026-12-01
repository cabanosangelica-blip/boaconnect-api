<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>BIMS Form A1 - Household Profile</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .req { color: #d00; font-weight: bold; }
        .blue-text { color: #0000cc; font-weight: bold; }

        .page-break {
            page-break-before: always;
        }

        /* Top Titles */
        .top-form-label {
            font-size: 9px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .main-title {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        /* Master Bordered Form Table */
        table.form-grid {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000;
        }

        table.form-grid th,
        table.form-grid td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: middle;
        }

        .note-bar {
            font-size: 8.5px;
            padding: 3px 6px !important;
            background: #fff;
        }

        .section-bar {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            font-size: 9.5px;
            padding: 3px !important;
            letter-spacing: 0.3px;
        }

        .sub-header-bar {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
            padding: 3px !important;
        }

        /* Part 1 Geographic Table (Inner Borderless Layout) */
        table.geo-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0;
        }

        table.geo-table td {
            border: none !important;
            padding: 3px 4px;
            font-size: 8.5px;
        }

        .geo-label {
            text-align: right;
            white-space: nowrap;
            padding-right: 6px !important;
        }

        .geo-line {
            border-bottom: 1px solid #000 !important;
            font-weight: bold;
            padding-left: 4px !important;
            height: 15px;
        }

        /* Checkbox Styling (Dejavu Sans supports crisp checkmarks in DomPDF) */
        .cb {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            line-height: 1;
            margin-right: 3px;
        }

        .option-list {
            line-height: 1.55;
            padding: 4px 6px;
        }

        .option-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .option-grid td {
            border: none !important;
            padding: 1px 2px;
            vertical-align: middle;
        }

        .guide-text {
            font-size: 8px;
            line-height: 1.32;
            padding: 4px 6px !important;
            vertical-align: top !important;
        }

        .field-name-col {
            font-weight: bold;
            text-align: right;
            padding-right: 8px !important;
            width: 12%;
        }

        .underline-inline {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 95px;
            padding: 0 4px;
            font-weight: bold;
        }

        /* PAGE 2 SPECIFIC STYLES */
        .p2-layout {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000;
        }

        .p2-layout > tbody > tr > td {
            border: 1px solid #000;
            padding: 0;
            vertical-align: top;
        }

        table.members-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.members-table th,
        table.members-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            font-size: 8px;
        }

        table.members-table th {
            background-color: #d9e1f2;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }

        .peach-banner {
            background-color: #fce4d6;
            font-weight: bold;
            text-align: left !important;
            padding: 2.5px 6px !important;
            font-size: 8.5px;
        }

        .member-row td {
            height: 18px;
            vertical-align: middle;
        }

        /* Right Sidebar Guide Instructions on Page 2 */
        .sidebar-cell {
            width: 24.5%;
            padding: 4px 5px !important;
            font-size: 7.3px;
            line-height: 1.25;
        }

        .sidebar-bullets {
            margin: 0 0 6px 0;
            padding-left: 11px;
        }

        .sidebar-bullets li {
            margin-bottom: 4px;
        }

        .ref-tables-wrap {
            width: 100%;
            border-collapse: collapse;
        }

        .ref-tables-wrap td {
            border: none !important;
            padding: 0;
            vertical-align: top;
        }

        table.ref-box {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #444;
            font-size: 7px;
            line-height: 1.2;
        }

        table.ref-box th {
            background-color: #fce4d6;
            border-bottom: 1px solid #444;
            padding: 3px 2px;
            text-align: center;
            font-weight: bold;
            font-size: 7.2px;
        }

        table.ref-box td {
            border: none !important;
            padding: 3px 4px;
            vertical-align: top;
        }

        .order-ol {
            margin: 2px 0 0 0;
            padding-left: 12px;
        }

        .order-ol li {
            margin-bottom: 3px;
        }
    </style>
</head>
<body>

    @php
        // Helper closures/variables to cleanly check active options whether passed as Enum or string
        $hhTypeVal = strtolower($household->household_type?->value ?? (string) $household->household_type ?? '');
        $tenureVal = strtolower($household->tenure_status?->value ?? (string) $household->tenure_status ?? '');
        $unitVal   = strtolower($household->household_unit?->value ?? (string) $household->household_unit ?? '');

        $cb = fn(bool $checked) => $checked ? '<span class="cb">&#9745;</span>' : '<span class="cb">&#9744;</span>';
    @endphp

    {{-- ===================================================================== --}}
    {{-- PAGE 1: HOUSEHOLD PROFILE                                             --}}
    {{-- ===================================================================== --}}

    <div class="top-form-label">BIMS Form A1: Household Profile</div>
    <div class="main-title">RECORDS OF BARANGAY INHABITANTS BY HOUSEHOLD</div>

    <table class="form-grid">
        {{-- NOTE ROW --}}
        <tr>
            <td colspan="3" class="note-bar">
                <strong>NOTE:</strong> Required fields are marked with an asterisk <span class="req">*</span>
            </td>
        </tr>

        {{-- PART 1 HEADER --}}
        <tr>
            <td colspan="3" class="section-bar">PART 1</td>
        </tr>

        {{-- PART 1 GEOGRAPHIC INFORMATION --}}
        <tr>
            <td colspan="3" style="padding: 4px 12px;">
                <table class="geo-table">
                    <tr>
                        <td class="geo-label" style="width: 22%;">REGION<span class="req">*</span></td>
                        <td class="geo-line" style="width: 16%;">{{ $household->region?->region ?? '' }}</td>
                        <td style="width: 12%;"></td>
                        <td class="geo-label" style="width: 24%;">NO. OF FAMILY/IES<span class="req">*</span></td>
                        <td class="geo-line text-center" style="width: 10%;">{{ $household->no_of_family ?? '' }}</td>
                        <td style="width: 16%;"></td>
                    </tr>
                    <tr>
                        <td class="geo-label">PROVINCE<span class="req">*</span></td>
                        <td class="geo-line">{{ $household->province?->province ?? '' }}</td>
                        <td></td>
                        <td class="geo-label">NO. OF HOUSEHOLD MEMBERS<span class="req">*</span></td>
                        <td class="geo-line text-center">{{ $household->no_of_hh_member ?? $household->residents->count() }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="geo-label">CITY/MUNICIPALITY<span class="req">*</span></td>
                        <td class="geo-line">{{ $household->city?->city ?? '' }}</td>
                        <td></td>
                        <td class="geo-label">NO. OF MIGRANT/S<span class="req">*</span></td>
                        <td class="geo-line text-center">{{ $household->no_of_migrant ?? '' }}</td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="geo-label">BARANGAY<span class="req">*</span></td>
                        <td class="geo-line">{{ $household->barangay?->barangay ?? '' }}</td>
                        <td colspan="4"></td>
                    </tr>
                    <tr>
                        <td class="geo-label">SITIO/PUROK</td>
                        <td class="geo-line">{{ $household->sitioPurok?->sitio_purok ?? $household->sitio_purok ?? '' }}</td>
                        <td colspan="4"></td>
                    </tr>
                    <tr>
                        <td class="geo-label">HOUSEHOLD COMPLETE ADDRESS<span class="req">*</span></td>
                        <td colspan="4" class="geo-line">{{ $household->complete_address ?? '' }}</td>
                        <td></td>
                    </tr>
                </table>
            </td>
        </tr>

        {{-- PART 2 HEADER --}}
        <tr>
            <td colspan="3" class="section-bar">PART 2</td>
        </tr>

        {{-- HOUSEHOLD HEAD DEFINITION BANNER --}}
        <tr>
            <td colspan="2" style="width: 39%; font-weight: bold; font-size: 9px; padding: 6px;">
                To be filled out by the Household Head:
            </td>
            <td style="width: 61%; font-size: 8.2px; line-height: 1.3; padding: 5px 6px;">
                <strong>HOUSEHOLD HEAD</strong> - responsible for the organization and care of the household, or who is regarded as such by the members of the household. He or she is the one who decides for the whole family, regardless of seniority or economic capacity.
            </td>
        </tr>

        {{-- FIELDS / GUIDE INSTRUCTIONS HEADERS --}}
        <tr>
            <td colspan="2" class="sub-header-bar">FIELDS</td>
            <td class="sub-header-bar">GUIDE INSTRUCTIONS</td>
        </tr>

        {{-- ROW 1: HOUSEHOLD TYPE --}}
        <tr>
            <td class="field-name-col">Household Type<span class="req">*</span></td>
            <td class="option-list" style="width: 27%;">
                <div>{!! $cb($hhTypeVal === 'nuclear' || $hhTypeVal === 'nuclear_family') !!} Nuclear Family</div>
                <div>{!! $cb($hhTypeVal === 'extended' || $hhTypeVal === 'extended_family') !!} Extended Family</div>
                <div>{!! $cb(in_array($hhTypeVal, ['single_parent', 'solo_parent', 'single_solo_parent'])) !!} Single/Solo Parent Family</div>
                <div>{!! $cb($hhTypeVal === 'childless' || $hhTypeVal === 'childless_family') !!} Childless Family</div>
                <div>{!! $cb(in_array($hhTypeVal, ['blended', 'stepfamily', 'blended_stepfamily'])) !!} Blended/Stepfamily</div>
                <div>{!! $cb(in_array($hhTypeVal, ['single_person', 'single_person_household'])) !!} Single Person Household</div>
                <div>{!! $cb(in_array($hhTypeVal, ['non_related', 'non_related_family'])) !!} Non-related Family</div>
                <div>
                    {!! $cb($hhTypeVal === 'others') !!} Others:
                    <span class="underline-inline">{{ $hhTypeVal === 'others' ? ($household->household_type_other ?? '') : '' }}</span>
                </div>
            </td>
            <td class="guide-text">
                <div style="margin-bottom: 3px;">Select your household type from the options provided.</div>
                <div><strong>Nuclear Family</strong> - unit composed of father, mother, and own (unmarried) children living together.</div>
                <div><strong>Extended Family</strong> - consists of parents with married children or presence of a father or mother with married children. It also includes other relatives such as grandparents, uncles, aunts, and cousins, etc. who share the same household.</div>
                <div><strong>Single/Solo Parent Family</strong> - the head of the household is either a mother, father, or a guardian who provides sole parental care and support of the child or children.</div>
                <div><strong>Childless Family</strong> - a couple with no child or children.</div>
                <div><strong>Blended/Stepfamily</strong> - formed by two people and the child or children of one or both of them from a previous relationship who share the same household.</div>
                <div><strong>Single Person Household</strong> - comprised of a person living alone.</div>
                <div><strong>Non-related Family</strong> - two or more families or two or more persons living together who are not related to each other by blood, marriage or adoption. For instance, a group of students or workers who decide to rent a place and make common arrangements for the preparation and consumption of their food, constitutes one household.</div>
            </td>
        </tr>

        {{-- ROW 2: TENURE STATUS --}}
        <tr>
            <td class="field-name-col">Tenure Status<span class="req">*</span></td>
            <td style="padding: 3px 6px;">
                <table class="option-grid">
                    <tr>
                        <td style="width: 42%;">{!! $cb($tenureVal === 'owner') !!} Owner</td>
                        <td style="width: 58%;">
                            {!! $cb($tenureVal === 'others') !!} Others:
                            <span class="underline-inline" style="min-width: 75px;">{{ $tenureVal === 'others' ? ($household->tenure_status_other ?? '') : '' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">{!! $cb($tenureVal === 'renter') !!} Renter</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                <div><strong>Owner</strong> - the household has legal possession or claims ownership of the housing unit and lot being occupied.</div>
                <div><strong>Renter</strong> - the household pays rent, either in cash or in kind, for the house/room (including lot) being occupied.</div>
            </td>
        </tr>

        {{-- ROW 3: HOUSEHOLD UNIT --}}
        <tr>
            <td class="field-name-col">Household Unit<span class="req">*</span></td>
            <td style="padding: 3px 6px;">
                <table class="option-grid">
                    <tr>
                        <td style="width: 48%;">{!! $cb(in_array($unitVal, ['single_house', 'single house'])) !!} Single House</td>
                        <td style="width: 52%;">{!! $cb($unitVal === 'condominium') !!} Condominium</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($unitVal === 'duplex') !!} Duplex</td>
                        <td>{!! $cb($unitVal === 'apartment') !!} Apartment</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($unitVal, ['townhouse', 'rowhouse', 'townhouse_rowhouse'])) !!} Townhouse/Rowhouse</td>
                        <td>
                            {!! $cb($unitVal === 'others') !!} Others:
                            <span class="underline-inline" style="min-width: 65px;">{{ $unitVal === 'others' ? ($household->household_unit_other ?? '') : '' }}</span>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="guide-text" style="vertical-align: middle !important;">
                Select your household unit from the options provided. For example, you may select "Single house."
            </td>
        </tr>

        {{-- ROW 4: HOUSEHOLD NAME --}}
        <tr>
            <td class="field-name-col" style="height: 28px;">Household Name</td>
            <td class="bold" style="padding: 4px 8px; font-size: 9.5px;">
                {{ $household->household_name ?? '' }}
            </td>
            <td class="guide-text" style="vertical-align: middle !important;">
                Indicate the name of your household. For example: "Dela Cruz Family," "Dela Cruz Residence," or "Dela Cruz Villa."
            </td>
        </tr>

        {{-- ROW 5: MONTHLY INCOME --}}
        <tr>
            <td class="field-name-col" style="height: 28px;">Monthly Income</td>
            <td class="bold" style="padding: 4px 8px; font-size: 9.5px;">
                @if($household->monthly_income !== null)
                    {{ number_format((float) $household->monthly_income, 2) }}
                @endif
            </td>
            <td class="guide-text" style="vertical-align: middle !important;">
                Indicate the total monthly income of your household including all household members who are working. For example, "50,000."
            </td>
        </tr>
    </table>


    {{-- ===================================================================== --}}
    {{-- PAGE 2: LIST OF HOUSEHOLD MEMBERS                                     --}}
    {{-- ===================================================================== --}}

    <div class="page-break"></div>

    @php
        // Separate Household Head from other members to match the two distinct form sections
        $headMember = $members->firstWhere('is_household_head', true);
        $otherMembers = $members->reject(fn($m) => $m->is_household_head)->values();

        // Pad remaining rows to 18 rows so the printed form retains its full-page grid
        $totalMemberRows = max(18, $otherMembers->count());
    @endphp

    <table class="p2-layout">
        {{-- TOP NOTE BAR --}}
        <tr>
            <td colspan="2" class="note-bar">
                <strong>NOTE:</strong> Required fields are marked with an asterisk <span class="req">*</span>
            </td>
        </tr>

        {{-- TOP SECTION HEADERS --}}
        <tr>
            <td class="section-bar" style="width: 75.5%;">LIST OF HOUSEHOLD MEMBERS</td>
            <td class="section-bar" style="width: 24.5%;">GUIDE INSTRUCTIONS</td>
        </tr>

        {{-- MAIN SPLIT BODY: LEFT TABLE + RIGHT GUIDE SIDEBAR --}}
        <tr>
            {{-- LEFT: HOUSEHOLD MEMBERS TABLE --}}
            <td>
                <table class="members-table">
                    <thead>
                        <tr>
                            <td colspan="7" style="background: #fff; font-weight: bold; font-size: 9px; padding: 5px 6px; text-align: left;">
                                To be filled out by the Household Head:
                            </td>
                        </tr>
                        <tr>
                            <th rowspan="2" style="width: 17%;">LAST NAME<span class="req">*</span></th>
                            <th rowspan="2" style="width: 20%;">FIRST NAME<span class="req">*</span></th>
                            <th rowspan="2" style="width: 14%;">MIDDLE NAME</th>
                            <th rowspan="2" style="width: 8%;">EXT. NAME</th>
                            <th style="width: 15%; padding: 3px 2px;">RELATIONSHIP TO<br>HOUSEHOLD HEAD<span class="req">*</span></th>
                            <th style="width: 13%; padding: 3px 2px;">SOURCE OF<br>INCOME</th>
                            <th rowspan="2" style="width: 13%;">MONTHLY<br>INCOME</th>
                        </tr>
                        <tr>
                            <th colspan="2" class="blue-text" style="padding: 2px; font-size: 7.8px;">
                                (Refer to codes below)
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        {{-- HOUSEHOLD HEAD SUBHEADER --}}
                        <tr>
                            <td colspan="7" class="peach-banner">Household Head</td>
                        </tr>

                        {{-- HOUSEHOLD HEAD DATA ROW --}}
                        <tr class="member-row">
                            <td class="bold">{{ $headMember->last_name ?? '' }}</td>
                            <td class="bold">{{ $headMember->first_name ?? '' }}</td>
                            <td>{{ $headMember->middle_name ?? '' }}</td>
                            <td class="text-center">{{ $headMember->ext_name ?? '' }}</td>
                            <td class="text-center">
                                @if($headMember)
                                    1 - Household Head
                                @endif
                            </td>
                            <td class="text-center">
                                @if($headMember?->source_of_income)
                                    {{ $headMember->source_of_income->code() }}
                                @endif
                            </td>
                            <td class="text-right">
                                @if($headMember && $headMember->monthly_income !== null)
                                    {{ number_format((float) $headMember->monthly_income, 2) }}
                                @endif
                            </td>
                        </tr>

                        {{-- OTHER HOUSEHOLD MEMBERS SUBHEADER --}}
                        <tr>
                            <td colspan="7" class="peach-banner">Household Members (Please follow the order listing)</td>
                        </tr>

                        {{-- MEMBER ROWS + BLANK FILLER ROWS --}}
                        @for($i = 0; $i < $totalMemberRows; $i++)
                            @php $member = $otherMembers->get($i); @endphp
                            <tr class="member-row">
                                <td>{{ $member->last_name ?? '' }}</td>
                                <td>{{ $member->first_name ?? '' }}</td>
                                <td>{{ $member->middle_name ?? '' }}</td>
                                <td class="text-center">{{ $member->ext_name ?? '' }}</td>
                                <td class="text-center">
                                    @if($member?->relationship_to_hh_head)
                                        {{ $member->relationship_to_hh_head->code() }} - {{ $member->relationship_to_hh_head->label() }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($member?->source_of_income)
                                        {{ $member->source_of_income->code() }}
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if($member && $member->monthly_income !== null)
                                        {{ number_format((float) $member->monthly_income, 2) }}
                                    @endif
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </td>

            {{-- RIGHT: GUIDE INSTRUCTIONS SIDEBAR --}}
            <td class="sidebar-cell">
                <ul class="sidebar-bullets">
                    <li><strong>In case of multiple families in one (1) household with two (2) household heads, please add an additional sheet for the list of household members of the 2nd household head.</strong></li>
                    <li>Provide a list of all household members based on the sequence/order listing below. Provide the Last Name, First Name, Middle Name, Extension Name (if applicable), and monthly income of all household members.</li>
                    <li>Indicate the relationship of the household members to the household head and source of income by selecting the appropriate number code below.</li>
                </ul>

                <table class="ref-tables-wrap">
                    <tr>
                        {{-- LEFT COLUMN: ORDER LISTING + SOURCE OF INCOME --}}
                        <td style="width: 48%; padding-right: 3px;">
                            <table class="ref-box" style="margin-bottom: 4px;">
                                <tr>
                                    <th>ORDER LISTING</th>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="bold" style="margin-bottom: 2px;">List the household members in this order:</div>
                                        <ol class="order-ol">
                                            <li>Household Head</li>
                                            <li>Spouse or Common-law/Live-in Partner of the Head</li>
                                            <li>Never-married children from oldest to youngest</li>
                                            <li>Ever-married children, spouse and their families from oldest to youngest</li>
                                            <li>Other relatives</li>
                                            <li>Non-relatives (such as domestic helper, boarder, etc.)</li>
                                        </ol>
                                    </td>
                                </tr>
                            </table>

                            <table class="ref-box">
                                <tr>
                                    <th>SOURCE OF INCOME</th>
                                </tr>
                                <tr>
                                    <td>
                                        <div>1 Employment</div>
                                        <div>2 Business</div>
                                        <div>3 Remittance</div>
                                        <div>4 Investments</div>
                                        <div>5 Pension</div>
                                        <div>6 Farming</div>
                                        <div>7 Fishing</div>
                                        <div>8 Others</div>
                                    </td>
                                </tr>
                            </table>
                        </td>

                        {{-- RIGHT COLUMN: RELATIONSHIP CODES --}}
                        <td style="width: 52%;">
                            <table class="ref-box">
                                <tr>
                                    <th>RELATIONSHIP TO HOUSEHOLD HEAD</th>
                                </tr>
                                <tr>
                                    <td>
                                        <div>1 Household Head</div>
                                        <div>2a Spouse</div>
                                        <div>2b Common-law/Live-in Partner</div>
                                        <div>3 Son</div>
                                        <div>4 Daughter</div>
                                        <div>5 Stepson</div>
                                        <div>6 Stepdaughter</div>
                                        <div>7 Son-in-law</div>
                                        <div>8 Daughter-in-law</div>
                                        <div>9 Grandson</div>
                                        <div>10 Granddaughter</div>
                                        <div>11 Father</div>
                                        <div>12 Mother</div>
                                        <div>13 Father-in-law</div>
                                        <div>14 Mother-in-law</div>
                                        <div>15 Brother</div>
                                        <div>16 Sister</div>
                                        <div>17 Brother-in-law</div>
                                        <div>18 Sister-in-law</div>
                                        <div>19 Uncle</div>
                                        <div>20 Aunt</div>
                                        <div>21 Nephew</div>
                                        <div>22 Niece</div>
                                        <div>23 Other relative</div>
                                        <div>24 Boarder</div>
                                        <div>25 Domestic Helper</div>
                                        <div>26 Other non-relative</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

</body>
</html>