<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\PrivacyNotice;

class PrivacyNoticeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PrivacyNotice::updateOrCreate(
            ['version' => '1.0'],
            [
                'title' => 'BOAConnect Data Privacy Notice',
                'content' => $this->content(),
                'effective_at' => null,
                'is_active' => true,
            ]
        );

        // Ensure only one notice is active.
        PrivacyNotice::where('version', '!=', '1.0')
            ->update(['is_active' => false]);
    }

    private function content(): string
    {
        return <<<'NOTICE'
1. INTRODUCTION

BOAConnect is a Barangay Information and Document Management System designed to support the delivery of barangay services and improve the management of resident information and official records.

The responsible Barangay or designated government office is committed to protecting your personal information in accordance with Republic Act No. 10173, otherwise known as the Data Privacy Act of 2012, its Implementing Rules and Regulations, and applicable issuances of the National Privacy Commission.

2. PERSONAL INFORMATION WE COLLECT

Depending on the services you use, BOAConnect may collect:

- Personal information, including your full name, date of birth, sex, civil status, nationality, address, and contact information.
- Household information, including household number, household members, and household composition.
- Account information, including email address, mobile number, and authentication records.
- Service-related information, including document requests, complaints, applications, and transaction records.
- Other information necessary for barangay programs and services, including sensitive personal information where applicable.

3. PURPOSES OF PROCESSING

Your personal information may be processed for:

- Resident registration and identity verification.
- Verification of residency and household information.
- Management of resident accounts.
- Processing and issuance of barangay certificates and official documents.
- Receiving and managing complaints and service requests.
- Supporting barangay programs and services.
- Sending verification codes, notifications, and service updates.
- Maintaining system security and audit records.
- Complying with applicable legal obligations.

4. LAWFUL BASIS FOR PROCESSING

Personal information is processed based on applicable lawful grounds under the Data Privacy Act of 2012, which may include compliance with legal obligations, performance of public functions, and other applicable lawful bases.

Where consent is the appropriate lawful basis, the necessary consent will be obtained separately.

5. DATA SHARING AND DISCLOSURE

Your personal information may be accessed by authorized barangay officials and personnel who need the information to perform their official duties.

Information may also be disclosed to government agencies, service providers, or other authorized parties when necessary for legitimate barangay operations, service delivery, or compliance with applicable laws.

6. DATA RETENTION

Personal information will be retained only for as long as necessary to fulfill the purposes for which it was collected, comply with applicable legal obligations, and satisfy government records management and archival requirements.

7. DATA SECURITY

BOAConnect implements appropriate organizational, physical, and technical safeguards intended to protect personal information against unauthorized access, disclosure, alteration, loss, and destruction.

Access to personal information is restricted according to assigned roles and authorized responsibilities.

8. YOUR RIGHTS AS A DATA SUBJECT

Subject to applicable laws and regulations, you have the right to:

- Be informed about the processing of your personal information.
- Access your personal information.
- Request correction of inaccurate or incomplete information.
- Request blocking, erasure, or destruction when legally applicable.
- Object to processing when permitted by law.
- File a complaint with the National Privacy Commission.
- Claim damages when entitled under applicable law.
- Exercise data portability when applicable.

9. CONTACT INFORMATION

Personal Information Controller: To be designated by the responsible government office.

Data Protection Officer: To be designated.

Office Address: To be provided.

Official Email Address: To be provided.

Contact Number: To be provided.

10. ACKNOWLEDGMENT

By proceeding with registration, you acknowledge that you have read and understood this Data Privacy Notice.

This acknowledgment confirms that the notice has been presented to you. It does not automatically constitute consent to all processing activities described above.

NOTICE;
    }
}
