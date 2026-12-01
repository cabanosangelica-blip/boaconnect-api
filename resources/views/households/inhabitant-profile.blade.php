<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>BIMS Form A2 - Inhabitant Profile</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .bold { font-weight: bold; }
        .italic { font-style: italic; }
        .req { color: #d00; font-weight: bold; }

        .page-break {
            page-break-before: always;
        }

        .top-form-label {
            font-size: 8.5px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .main-title {
            text-align: center;
            font-size: 11.5px;
            font-weight: bold;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        /* Master Form Table */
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

        .privacy-box {
            font-size: 7.5px;
            line-height: 1.3;
            padding: 4px 6px !important;
            background: #fff;
        }

        .note-bar {
            font-size: 8px;
            padding: 3px 6px !important;
            background: #fff;
        }

        .section-bar {
            background-color: #d9d9d9;
            font-weight: bold;
            text-align: center;
            font-size: 9px;
            padding: 3px !important;
            letter-spacing: 0.3px;
        }

        .sub-header-bar {
            background-color: #e6e6e6;
            font-weight: bold;
            text-align: center;
            font-size: 8.5px;
            padding: 2.5px !important;
        }

        .field-label {
            font-weight: bold;
            text-align: right;
            padding-right: 6px !important;
            width: 17%;
            background-color: #fafafa;
        }

        .sub-field-label {
            font-weight: bold;
            text-align: right;
            padding-right: 6px !important;
            width: 15%;
            background-color: #fafafa;
        }

        .field-value {
            font-weight: bold;
            font-size: 8.5px;
            padding: 3px 6px !important;
        }

        .guide-text {
            font-size: 7.3px;
            line-height: 1.28;
            padding: 3px 5px !important;
            vertical-align: top !important;
            width: 45%;
        }

        /* Checkboxes */
        .cb {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            line-height: 1;
            margin-right: 2px;
        }

        table.inner-grid {
            width: 100%;
            border-collapse: collapse;
        }

        table.inner-grid td {
            border: none !important;
            padding: 1px 2px;
            vertical-align: middle;
            font-size: 7.8px;
        }

        /* Infant Age Lookup Mini Table */
        table.infant-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        table.infant-table td {
            border: 1px solid #888 !important;
            padding: 1.5px 3px;
            font-size: 6.8px;
            line-height: 1.2;
            vertical-align: top;
        }

        .underline-inline {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 75px;
            padding: 0 3px;
            font-weight: bold;
        }

        /* Certification & Signature Block */
        .cert-text {
            font-size: 7.6px;
            line-height: 1.35;
            padding: 6px 8px !important;
            text-align: justify;
        }

        .sig-line {
            border-bottom: 1px solid #000;
            height: 24px;
            margin: 0 auto 2px auto;
            width: 85%;
        }

        .hh-num-box {
            border: 1px solid #000;
            height: 20px;
            padding: 2px 5px;
            font-weight: bold;
            font-size: 9px;
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    
    @php
        // Normalize enum values and plain strings.
        $norm = fn($val) => strtolower(trim((string) ($val?->value ?? $val ?? '')));

        $residentType = $norm($resident->type_of_resident);
        $sex          = $norm($resident->sex);
        $gender       = $norm($resident->gender);
        $civilStatus  = $norm($resident->civil_status);
        $education    = $norm($resident->highest_educ_attainment);
        $bloodType    = strtoupper(trim((string) ($resident->blood_type?->value ?? $resident->blood_type ?? '')));
        $complexion   = $norm($resident->complexion);
        $nationality  = $norm($resident->nationality);
        $religion     = $norm($resident->religion);

        // Government assistance is a single enum value.
        $assistance = $norm($resident->govt_asst_progam);

        // Sector selection is stored in the resident_sectors pivot.
        $sectors = $resident->sectors
            ->filter(fn ($sector) => $sector->pivot?->registered)
            ->pluck('sector_code')
            ->map(fn ($value) => strtolower(trim((string) $value)))
            ->toArray();

        // Boolean fields.
        $pregnant = $resident->pregnant_woman;
        $registeredVoter = $resident->registered_voter;
        $residentVoter = $resident->resident_voter;

        $cb = fn(bool $checked) =>
            $checked
                ? '<span class="cb">&#9745;</span>'
                : '<span class="cb">&#9744;</span>';
    @endphp

    {{-- ===================================================================== --}}
    {{-- PAGE 1                                                                --}}
    {{-- ===================================================================== --}}

    <div class="top-form-label">BIMS Form A2: Inhabitant Profile</div>
    <div class="main-title">INDIVIDUAL RECORDS OF BARANGAY INHABITANT</div>

    <table class="form-grid">
        {{-- PRIVACY NOTICE --}}
        <tr>
            <td colspan="4" class="privacy-box">
                <strong>Privacy Notice:</strong><br>
                The Barangay collects your personal information to establish an updated record of its inhabitants as mandated pursuant to Section 394(c) of the Local Government Code of 1991 or RA 7160. By granting your consent, you acknowledge the authority of the Barangay to process your personal information for easy identification of inhabitants, as a tool in planning, and as an updated reference in the number of inhabitants of the barangay, subject to the provisions of the Data Privacy Act of 2012.
            </td>
        </tr>

        {{-- REQUIRED NOTE --}}
        <tr>
            <td colspan="4" class="note-bar">
                <strong>NOTE:</strong> Required fields are marked with an asterisk <span class="req">*</span>
            </td>
        </tr>

        {{-- INHABITANT INFORMATION --}}
        <tr>
            <td colspan="4" class="section-bar">INHABITANT INFORMATION</td>
        </tr>
        <tr>
            <td colspan="3" class="sub-header-bar" style="width: 55%;">FIELDS</td>
            <td class="sub-header-bar" style="width: 45%;">GUIDE INSTRUCTIONS</td>
        </tr>
        <tr>
            <td class="field-label">Type of Resident<span class="req">*</span></td>
            <td colspan="2" style="padding: 4px 6px;">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 32%;">{!! $cb($residentType === 'migrant') !!} Migrant</td>
                        <td style="width: 36%;">{!! $cb(in_array($residentType, ['non-migrant', 'non_migrant', 'nonmigrant'])) !!} Non-Migrant</td>
                        <td style="width: 32%;">{!! $cb($residentType === 'transient') !!} Transient</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                <div>Select from the options provided:</div>
                <div><strong>Non-migrant</strong> - individuals who are staying for 5 years + 1 day.</div>
                <div><strong>Migrant</strong> - individuals who are staying for 6 months + 1 day up to 5 years.</div>
                <div><strong>Transient</strong> - individuals who are staying for less than 6 months, with the intent to return to their original residence/barangay of origin.</div>
            </td>
        </tr>

        {{-- PERSONAL INFORMATION --}}
        <tr>
            <td colspan="4" class="section-bar">PERSONAL INFORMATION</td>
        </tr>

        <tr>
            <td class="field-label">PhilSys Card No.</td>
            <td colspan="2" class="field-value">{{ $resident->philsys_card_no ?? '' }}</td>
            <td class="guide-text">
                Provide your 16 digit PhilSys Card Number (PCN). For example, "1234-5678-9101-1213"
            </td>
        </tr>

        <tr>
            <td class="field-label">Last Name<span class="req">*</span></td>
            <td colspan="2" class="field-value">{{ $resident->last_name ?? '' }}</td>
            <td class="guide-text">
                Provide your last name. For example, if your full name is John Michael Santos Dela Cruz, Jr., indicate "Dela Cruz."
            </td>
        </tr>

        <tr>
            <td class="field-label">First Name<span class="req">*</span></td>
            <td colspan="2" class="field-value">{{ $resident->first_name ?? '' }}</td>
            <td class="guide-text">
                Provide your first name. For example, if your full name is John Michael Santos Dela Cruz, Jr., indicate "John Michael."
            </td>
        </tr>

        <tr>
            <td class="field-label">Middle Name</td>
            <td colspan="2" class="field-value">{{ $resident->middle_name ?? '' }}</td>
            <td class="guide-text">
                Provide your middle name. For example, if your full name is John Michael Santos Dela Cruz, Jr., indicate "Santos."
            </td>
        </tr>

        <tr>
            <td class="field-label">Extension Name</td>
            <td colspan="2" class="field-value">{{ $resident->ext_name ?? $resident->extension_name ?? '' }}</td>
            <td class="guide-text">
                If applicable, provide your extension name. For example, if your name is John Michael Santos Dela Cruz, Jr., indicate "Jr."
            </td>
        </tr>

        <tr>
            <td class="field-label">Date of Birth<span class="req">*</span></td>
            <td colspan="2" class="field-value">
                {{ $resident->date_of_birth ? \Carbon\Carbon::parse($resident->date_of_birth)->format('m/d/Y') : '' }}
            </td>
            <td class="guide-text">
                Provide your date of birth in the format MM-DD-YYYY. For example, if your date of birth is June 1, 1990, indicate 06/01/1990.
            </td>
        </tr>

        <tr>
            <td class="field-label">
                Age<span class="req">*</span><br>
                <span style="font-weight: normal; font-size: 7px;">(as of last birthday)</span>
            </td>
            <td colspan="2" class="field-value">{{ $resident->age ?? '' }}</td>
            <td class="guide-text">
                <div>Provide your age as of last birthday. For infants, select response below:</div>
                <table class="infant-table">
                    <tr>
                        <td>0 - 29 days old = 0<br>1 month = 0.08<br>2 mos. = 0.17</td>
                        <td>3 mos. = 0.25<br>4 mos. = 0.33<br>5 mos. = 0.42</td>
                        <td>6 mos. = 0.50<br>7 mos. = 0.58<br>8 mos. = 0.67</td>
                        <td>9 mos. = 0.75<br>10 mos. = 0.83<br>11 mos. = 0.92</td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td class="field-label">Place of Birth<span class="req">*</span></td>
            <td colspan="2" class="field-value">{{ $resident->place_of_birth ?? '' }}</td>
            <td class="guide-text">
                Provide the city or town where you were born. For example, "Quezon City."
            </td>
        </tr>

        <tr>
            <td class="field-label">Residence of Mother Upon Birth</td>
            <td colspan="2" class="field-value">{{ $resident->res_mother_upon_birth ?? '' }}</td>
            <td class="guide-text">
                Provide the city or town where your mother permanently resides at the time of your birth. For example, "Caloocan City."
            </td>
        </tr>

        <tr>
            <td class="field-label">Sex<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 40%;">{!! $cb($sex === 'male') !!} Male</td>
                        <td style="width: 60%;">{!! $cb($sex === 'female') !!} Female</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                Provide your sex by selecting from the options provided.
            </td>
        </tr>

        <tr>
            <td class="field-label">Gender</td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 33%;">{!! $cb($gender === 'lesbian') !!} Lesbian</td>
                        <td style="width: 33%;">{!! $cb($gender === 'queer') !!} Queer</td>
                        <td style="width: 34%;">{!! $cb($gender === 'asexual') !!} Asexual</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($gender === 'gay') !!} Gay</td>
                        <td>{!! $cb($gender === 'intersex') !!} Intersex</td>
                        <td>
                            {!! $cb($gender === 'others') !!} Others:
                            <span class="underline-inline" style="min-width: 42px;">{{ $gender === 'others' ? ($resident->gender_other ?? '') : '' }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>{!! $cb($gender === 'bisexual') !!} Bisexual</td>
                        <td colspan="2">{!! $cb($gender === 'transgender') !!} Transgender</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                If applicable, select your gender from the options provided.
            </td>
        </tr>

        <tr>
            <td class="field-label">Civil Status<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 52%;">{!! $cb(in_array($civilStatus, ['single', 'single/never married', 'never_married'])) !!} Single/Never Married</td>
                        <td style="width: 48%;">{!! $cb($civilStatus === 'divorced') !!} Divorced</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($civilStatus === 'married') !!} Married</td>
                        <td>{!! $cb($civilStatus === 'separated') !!} Separated</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($civilStatus, ['common law', 'live-in', 'common_law', 'common-law/live-in'])) !!} Common Law/Live-in</td>
                        <td>{!! $cb($civilStatus === 'annulled') !!} Annulled</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($civilStatus === 'widowed') !!} Widowed</td>
                        <td>{!! $cb($civilStatus === 'unknown') !!} Unknown</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                Select your marital status from the options provided.<br>
                <strong>Single</strong> - a person who has never been married. <strong>Married</strong> - a person married in a religious, civil ceremony or tribal rites, either living with his/her spouse or temporarily living apart because his/her spouse is employed elsewhere. <strong>Common-law/Live-in</strong> – a person cohabiting or living consensually with another person as husband and wife without the benefit of a legal marriage. <strong>Widowed</strong> - dissolved by death of spouse. <strong>Divorced</strong> - dissolved legally. <strong>Separated</strong> - separated legally or not due to marital discord. <strong>Annulled</strong> - declared null and void. <strong>Unknown</strong> - unknown or concealed.
            </td>
        </tr>

        <tr>
            <td class="field-label">Pregnant Women<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 40%;">{!! $cb($pregnant === true) !!} Yes</td>
                        <td style="width: 60%;">{!! $cb($pregnant === false) !!} No</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                For female inhabitants, indicate if you are pregnant by selecting "Yes" or "No."
            </td>
        </tr>

        <tr>
            <td class="field-label">Highest Educational Attainment</td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 50%;">{!! $cb(in_array($education, ['no education', 'no_education'])) !!} No education</td>
                        <td style="width: 50%;">{!! $cb(in_array($education, ['junior hs graduate', 'junior_hs_graduate'])) !!} Junior HS Graduate</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['pre-school', 'preschool', 'pre_school'])) !!} Pre-school</td>
                        <td>{!! $cb(in_array($education, ['senior hs level', 'senior_hs_level'])) !!} Senior HS Level</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['elementary level', 'elementary_level'])) !!} Elementary Level</td>
                        <td>{!! $cb(in_array($education, ['senior hs graduate', 'senior_hs_graduate'])) !!} Senior HS Graduate</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['elementary graduate', 'elementary_graduate'])) !!} Elementary Graduate</td>
                        <td>{!! $cb(in_array($education, ['vocational/tech', 'vocatioal/tech', 'vocational'])) !!} Vocational/Tech</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['high school level', 'high_school_level'])) !!} High School Level</td>
                        <td>{!! $cb(in_array($education, ['college level', 'college_level'])) !!} College Level</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['high school graduate', 'high_school_graduate'])) !!} High School Graduate</td>
                        <td>{!! $cb(in_array($education, ['college graduate', 'college_graduate'])) !!} College Graduate</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($education, ['junior hs', 'junior_hs', 'junior hs level'])) !!} Junior HS</td>
                        <td>{!! $cb(in_array($education, ['post-graduate', 'postgraduate', 'post_graduate'])) !!} Post-graduate</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                Select your highest educational attainment from the options provided. For example, you may select "College Graduate."
            </td>
        </tr>

        <tr>
            <td class="field-label">Profession / Occupation</td>
            <td colspan="2" class="field-value">{{ $resident->profession_occupation ?? '' }}</td>
            <td class="guide-text">
                Provide your Profession or Occupation. For example, "Employee."
            </td>
        </tr>

        {{-- CONTACT DETAILS --}}
        <tr>
            <td colspan="4" class="section-bar">CONTACT DETAILS</td>
        </tr>

        <tr>
            <td class="field-label">Email Address:</td>
            <td colspan="2" class="field-value">{{ $resident->email_address ?? '' }}</td>
            <td class="guide-text">Provide your email address. For example, "john.delacruz@example.com."</td>
        </tr>

        <tr>
            <td class="field-label">Mobile Number</td>
            <td colspan="2" class="field-value">{{ $resident->mobile_no ?? '' }}</td>
            <td class="guide-text">Provide your active registered mobile number with exactly 11 digits. For example, "09171234567."</td>
        </tr>

        <tr>
            <td class="field-label">Tel. Number:</td>
            <td colspan="2" class="field-value">{{ $resident->tel_no ?? '' }}</td>
            <td class="guide-text">Provide your telephone number. For example, "02-1234567."</td>
        </tr>

        {{-- ADDRESS (9 NESTED ROWS) --}}
        <tr>
            <td rowspan="9" class="field-label" style="width: 11%;">Address<span class="req">*</span></td>
            <td class="sub-field-label" style="width: 15%;">Region<span class="req">*</span></td>
            <td class="field-value" style="width: 29%;">{{ $resident->region?->region ?? '' }}</td>
            <td class="guide-text">Provide the region where you are residing. For example, "National Capital Region."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Province<span class="req">*</span></td>
            <td class="field-value">{{ $resident->province?->province ?? '' }}</td>
            <td class="guide-text">Provide the name of your province, highly urbanized city (HUC), or independent component city (ICC) where you are residing. For example, "Metro Manila."</td>
        </tr>
        <tr>
            <td class="sub-field-label">City/Municipality<span class="req">*</span></td>
            <td class="field-value">{{ $resident->city?->city ?? '' }}</td>
            <td class="guide-text">Provide the city, municipality, sub-municipality, or special geographic unit (SGU) where you are residing. For example, "Quezon City."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Barangay<span class="req">*</span></td>
            <td class="field-value">{{ $resident->barangay?->barangay ?? '' }}</td>
            <td class="guide-text">Provide the name of barangay where you are residing. For example, "Brgy. Bago Bantay."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Sitio/Purok:</td>
            <td class="field-value">{{ $resident->sitioPurok?->sitio_purok ?? $resident->sitio_purok ?? '' }}</td>
            <td class="guide-text">Provide the name of the Sitio/Purok where you are residing. For example, "Purok A."</td>
        </tr>
        <tr>
            <td class="sub-field-label">House/Block/Lot No.:</td>
            <td class="field-value">{{ $resident->house_no ?? '' }}</td>
            <td class="guide-text">Provide the house number, block, or lot number of your residence. For example, "Block 5 Lot 3."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Street Name:</td>
            <td class="field-value">{{ $resident->street_name ?? '' }}</td>
            <td class="guide-text">Provide the street name of your residence. For example, "Sampaguita Street."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Subdivision/Village:</td>
            <td class="field-value">{{ $resident->subdivision ?? '' }}</td>
            <td class="guide-text">Provide the name of the subdivision or village of your residence. For example, "Greenfields."</td>
        </tr>
        <tr>
            <td class="sub-field-label">Zip Code:</td>
            <td class="field-value">{{ $resident->zip_code ?? '' }}</td>
            <td class="guide-text">Provide the zip code of your residence. For example, "1100."</td>
        </tr>
    </table>


    {{-- ===================================================================== --}}
    {{-- PAGE 2                                                                --}}
    {{-- ===================================================================== --}}

    <div class="page-break"></div>

    <div class="top-form-label">BIMS Form A2: Inhabitant Profile</div>

    <table class="form-grid">
        {{-- IDENTITY INFORMATION --}}
        <tr>
            <td colspan="4" class="section-bar">IDENTITY INFORMATION</td>
        </tr>
        <tr>
            <td colspan="3" class="sub-header-bar" style="width: 55%;">FIELDS</td>
            <td class="sub-header-bar" style="width: 45%;">GUIDE INSTRUCTIONS</td>
        </tr>

        <tr>
            <td class="field-label">Blood Type:</td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 25%;">{!! $cb($bloodType === 'A+') !!} A+</td>
                        <td style="width: 25%;">{!! $cb($bloodType === 'A-') !!} A-</td>
                        <td style="width: 25%;">{!! $cb($bloodType === 'O+') !!} O+</td>
                        <td style="width: 25%;">{!! $cb($bloodType === 'O-') !!} O-</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($bloodType === 'B+') !!} B+</td>
                        <td>{!! $cb($bloodType === 'B-') !!} B-</td>
                        <td>{!! $cb($bloodType === 'AB+') !!} AB+</td>
                        <td>{!! $cb($bloodType === 'AB-') !!} AB-</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Select your blood type from the options provided. For example, you may select "O+."</td>
        </tr>

        <tr>
            <td class="field-label">Height (m)</td>
            <td colspan="2" class="field-value">{{ $resident->height ?? '' }}</td>
            <td class="guide-text">Provide your height in meters. This should be a numerical value. For example, "1.75."</td>
        </tr>

        <tr>
            <td class="field-label">Weight (kg)</td>
            <td colspan="2" class="field-value">{{ $resident->weight ?? '' }}</td>
            <td class="guide-text">Provide your weight in kilograms. This should be a numerical value. For example, "70."</td>
        </tr>

        <tr>
            <td class="field-label">Complexion</td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 33%;">{!! $cb($complexion === 'fair') !!} Fair</td>
                        <td style="width: 33%;">{!! $cb($complexion === 'medium') !!} Medium</td>
                        <td style="width: 34%;">{!! $cb($complexion === 'dark') !!} Dark</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Describe your complexion by selecting from the options provided.</td>
        </tr>

        <tr>
            <td class="field-label">Nationality<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 50%;">{!! $cb(in_array($nationality, ['filipino', 'filipino citizen'])) !!} Filipino Citizen</td>
                        <td style="width: 50%;">{!! $cb(in_array($nationality, ['foreign', 'foreign citizen'])) !!} Foreign Citizen</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array($nationality, ['dual', 'dual citizen'])) !!} Dual Citizen</td>
                        <td>{!! $cb(in_array($nationality, ['none', 'no citizenship'])) !!} No Citizenship</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Select your nationality from the options provided.</td>
        </tr>

        <tr>
            <td class="field-label">Registered Voter<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 40%;">{!! $cb($registeredVoter === true) !!} Yes</td>
                        <td style="width: 60%;">{!! $cb($registeredVoter === false) !!} No</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Indicate if you are a registered voter by selecting "Yes" or "No."</td>
        </tr>

        <tr>
            <td class="field-label">Resident Voter<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 40%;">{!! $cb($residentVoter === true) !!} Yes</td>
                        <td style="width: 60%;">{!! $cb($residentVoter === false) !!} No</td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Indicate if you are a voter in the area of your residence by selecting "Yes" or "No."</td>
        </tr>

        <tr>
            <td class="field-label">Last Voted Year<span class="req">*</span></td>
            <td colspan="2" class="field-value">{{ $resident->last_voted_yr ?? '' }}</td>
            <td class="guide-text">Provide the year you last voted. For example, "2025."</td>
        </tr>

        <tr>
            <td class="field-label">Ethnicity</td>
            <td colspan="2" class="field-value">{{ $resident->ethnicity?->ethnicity ?? '' }}</td>
            <td class="guide-text">Specify your ethnicity. You may refer to BIMS Form 1.A for options.</td>
        </tr>

        <tr>
            <td class="field-label">Religion<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 46%;">{!! $cb($religion === 'roman catholic') !!} Roman Catholic</td>
                        <td style="width: 54%;">{!! $cb($religion === 'bible baptist church') !!} Bible Baptist Church</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($religion === 'islam') !!} Islam</td>
                        <td>{!! $cb(in_array($religion, ["jehovah's witnesses", 'jehovahs witnesses'])) !!} Jehovah's Witnesses</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($religion === 'iglesia ni cristo') !!} Iglesia ni Cristo</td>
                        <td>{!! $cb($religion === 'church of jesus christ of latter-day saints') !!} Church of Jesus Christ of Latter-day Saints</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($religion === 'christian') !!} Christian</td>
                        <td>{!! $cb($religion === 'united church of christ in the philippines') !!} United Church of Christ in the Philippines</td>
                    </tr>
                    <tr>
                        <td>{!! $cb($religion === 'aglipayan church') !!} Aglipayan Church</td>
                        <td>{!! $cb($religion === 'seventh-day adventist') !!} Seventh-day Adventist</td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            {!! $cb($religion === 'others') !!} Others:
                            <span class="underline-inline" style="min-width: 110px;">{{ $religion === 'others' ? ($resident->religion_other ?? '') : '' }}</span>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">Select your religion from the options provided. For example, you may select "Roman Catholic."</td>
        </tr>

        {{-- MOTHER'S MAIDEN NAME (3 NESTED ROWS) --}}
        <tr>
            <td rowspan="3" class="field-label" style="width: 11%;">Mother's Maiden Name</td>
            <td class="sub-field-label" style="width: 15%;">First Name</td>
            <td class="field-value" style="width: 29%;">{{ $resident->mother_fname ?? '' }}</td>
            <td rowspan="3" class="guide-text">
                Provide your mother's maiden name which is her unmarried name/surname prior to marriage. For example,<br>
                First Name: Maria &nbsp; Middle Name: Santos &nbsp; Last Name: De La Cruz
            </td>
        </tr>
        <tr>
            <td class="sub-field-label">Middle Name:</td>
            <td class="field-value">{{ $resident->mother_midname ?? '' }}</td>
        </tr>
        <tr>
            <td class="sub-field-label">Last Name</td>
            <td class="field-value">{{ $resident->mother_lname ?? '' }}</td>
        </tr>

        {{-- BENEFICIARY INFORMATION --}}
        <tr>
            <td colspan="4" class="section-bar">BENEFICIARY INFORMATION</td>
        </tr>
        <tr>
            <td class="field-label">Government Assistance Program<span class="req">*</span></td>
            <td colspan="2">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 45%;">
                            {!! $cb($assistance === '4ps') !!} 4Ps
                        </td>
                        <td style="width: 55%;">
                            {!! $cb($assistance === 'slp') !!} SLP
                        </td>
                    </tr>
                    <tr>
                        <td>
                            {!! $cb($assistance === 'tupad') !!} TUPAD
                        </td>
                        <td>
                            {!! $cb($assistance === 'others') !!} Others:
                            <span class="underline-inline" style="min-width: 65px;">
                                {{ $assistance === 'others' ? ($resident->govt_asst_progam_other ?? '') : '' }}
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
            <td class="guide-text">
                Indicate if you are a qualified beneficiary or enrolled in any government assistance program:<br>
                <strong>4Ps</strong> - Pantawid Pamilyang Pilipino Program<br>
                <strong>TUPAD</strong> - Tulong Panghanapbuhay sa Ating Disadvantaged/Displaced Workers<br>
                <strong>SLP</strong> - Sustainable Livelihood Program
            </td>
        </tr>

        {{-- SECTORAL INFORMATION --}}
        <tr>
            <td colspan="4" class="section-bar">SECTORAL INFORMATION</td>
        </tr>
        <tr>
            <td class="field-label">Sector<span class="req">*</span></td>
            <td colspan="2" style="padding: 3px 5px;">
                <table class="inner-grid">
                    <tr>
                        <td style="width: 52%;">{!! $cb(in_array('employed', $sectors)) !!} Employed</td>
                        <td style="width: 48%;">{!! $cb(in_array('unemployed', $sectors)) !!} Unemployed</td>
                    </tr>
                    <tr>
                        <td colspan="2">{!! $cb(in_array('ofw', $sectors)) !!} Overseas Filipino Worker (OFW)</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array('indigenous', $sectors, true)) !!} Indigenous People (IP)</td>
                        <td>{!! $cb(in_array('student', $sectors)) !!} Student</td>
                    </tr>
                    <tr>
                        <td colspan="2">{!! $cb(in_array('osc', $sectors)) !!} Out of School Children (OSC) (6-14 y.o.)</td>
                    </tr>
                    <tr>
                        <td colspan="2">{!! $cb(in_array('osy', $sectors)) !!} Out of School Youth (OSY) (15-24 y.o.)</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array('migrant', $sectors)) !!} Migrant</td>
                        <td>{!! $cb(in_array('refugee', $sectors)) !!} Refugee</td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array('senior_citizen', $sectors, true)) !!} Senior Citizen (SC)</td>
                        <td>
                            <strong>Registered?</strong>
                            {!! $cb((bool) ($resident->is_sc_registered ?? false)) !!} Yes
                            {!! $cb(isset($resident->is_sc_registered) && !$resident->is_sc_registered) !!} No
                        </td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array('pwd', $sectors)) !!} Persons with Disability (PWD)</td>
                        <td>
                            <strong>Registered?</strong>
                            {!! $cb((bool) ($resident->is_pwd_registered ?? false)) !!} Yes
                            {!! $cb(isset($resident->is_pwd_registered) && !$resident->is_pwd_registered) !!} No
                        </td>
                    </tr>
                    <tr>
                        <td>{!! $cb(in_array('solo_parent', $sectors, true)) !!} Single/Solo Parent</td>
                        <td>
                            <strong>Registered?</strong>
                            {!! $cb((bool) ($resident->is_solo_parent_registered ?? false)) !!} Yes
                            {!! $cb(isset($resident->is_solo_parent_registered) && !$resident->is_solo_parent_registered) !!} No
                        </td>
                    </tr>
                </table>
            </td>
            <td class="guide-text" style="font-size: 6.7px; line-height: 1.22;">
                Select the sector you belong to from the options provided. You may select more than one as applicable.<br>
                <strong>Employed</strong> - persons 15 y.o. and over at work or with a job but not at work.<br>
                <strong>Unemployed</strong> - persons 15 y.o. and over without work, available/seeking work, or not seeking work.<br>
                <strong>Overseas Filipino Worker (OFW)</strong> - Filipino worker engaged in remunerated activity in a country where not a legal resident.<br>
                <strong>Indigenous People (IP)</strong> - homogenous societies who have continuously lived as organized community on communally bounded territory.<br>
                <strong>Student</strong> - person formally enrolled in a school or college/university.<br>
                <strong>Out of School Children (OSC)</strong> – children aged 6 to 14 years not attending school.<br>
                <strong>Out of School Youth (OSY)</strong> – individuals aged 15 to 24 years not attending school, no post-secondary course, and not working.<br>
                <strong>Migrant</strong> - moved from one geographic/political area to another involving change of usual residence.<br>
                <strong>Refugee</strong> - fled their country to escape conflict, violence, or persecution.<br>
                <strong>Senior Citizen (SC)</strong> - aged sixty (60) years and over.<br>
                <strong>Person with Disabilities (PWD)</strong> - long-term physical, mental, intellectual or sensory impairments.<br>
                <strong>Single/Solo Parent</strong> - provides sole parental care and support for the child/children.
            </td>
        </tr>

        {{-- CERTIFICATION & SIGNATURE --}}
        <tr>
            <td colspan="4" class="cert-text">
                I hereby certify that the above information are true and correct to the best of my knowledge. I understand that for the Barangay to carry out its mandate pursuant to Section 394 (d)(6) of the Local Government Code of 1991, they must necessarily process my personal information for easy identification of inhabitants, as a tool in planning, and as an updated reference in the number of inhabitants of the Barangay. Therefore, I grant my consent that my data will be stored in the LGUSS-BIMS which is a highly secured tool that is being used by the barangay.
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding: 8px 10px; vertical-align: bottom; width: 50%;">
                <div class="sig-line"></div>
                <div class="text-center bold" style="font-size: 8px;">Signature Over Printed Name of Inhabitant</div>
            </td>
            <td colspan="2" style="padding: 8px 10px; vertical-align: bottom; width: 50%;">
                <div class="sig-line" style="width: 65%;"></div>
                <div class="text-center bold" style="font-size: 8px;">Date Accomplished</div>
            </td>
        </tr>

        {{-- HOUSEHOLD NUMBER FOOTER --}}
        <tr>
            <td colspan="2" style="padding: 5px 8px; vertical-align: middle;">
                <div class="bold" style="margin-bottom: 3px;">Household Number</div>
                <div class="hh-num-box">{{ $resident->household?->household_no ?? $resident->household_no ?? '' }}</div>
            </td>
            <td colspan="2" style="padding: 5px 8px; vertical-align: middle; font-size: 7.5px;">
                <strong>NOTE:</strong> The household number shall be system generated and shall be filled out by the Barangay Secretary
            </td>
        </tr>
    </table>

</body>
</html>