<?php

namespace Database\Seeders;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Illuminate\Database\Seeder;

class ChecklistSeeder extends Seeder
{
    /**
     * Create the inspection checklist from the client's Word document:
     * 7 sections, their questions and their sub-items.
     */
    public function run(): void
    {
        // The checklist is only seeded once. After that, admins edit it on the
        // Checklist page, and running this again must not overwrite their changes.
        if (ChecklistSection::count() > 0) {
            return;
        }

        // Each section lists its questions in order.
        // The array after a question holds its sub-items ([] = no sub-items).
        $checklist = [
            'facilities' => [
                'name' => 'Facilities',
                'questions' => [
                    'External signage and lighting operational' => [],
                    'Exterior clean and grounds are free of trash' => [],
                    'Blanket Warmer Set Appropriately (<130F)' => [],
                    'Call System Operational' => [],
                    'No unauthorized equipment' => [
                        'Box fans',
                        'Space heaters',
                        'Extension cords/temporary wiring only',
                    ],
                    'No boxes on floor' => [],
                    'Supply Room' => [
                        '<18 in ceiling clearance',
                        'Barriers on bottom shelf',
                        'No shipping boxes',
                        'No expired supplies',
                        'Overall Organization',
                    ],
                    'Emergency Exits' => [
                        'Emergency exits labeled',
                        'Emergency exits not blocked',
                        'Evacuation plans posted appropriately',
                    ],
                    'Oxygen Closet' => [
                        'Oxygen manifold operational',
                        'Vacuum pump operational',
                        'Oxygen bottles secured with chain',
                        'Oxygen tagged full/empty',
                        'Empty tanks stored separate from full tanks',
                    ],
                    'Fire Safety' => [
                        'Extinguishers checked and dated',
                        'FACP labeled',
                        'FACP Inspection current',
                        'Fire walls labeled',
                        'Fire walls sealed',
                        'Roles and responsibility tags present',
                        'Fire drill documented appropriately',
                        'Egress/Emergency/Canopy lights operational',
                    ],
                    'No doors propped open' => [],
                    'Doors operational' => [],
                    'Panels' => [
                        'Oxygen panel operational and accurate',
                        'Vacuum pump panel operational and accurate',
                    ],
                    'Interior lights operational' => [],
                    'Ceiling tiles without water stains' => [],
                    'Walls, paint, and cabinet maintained' => [],
                    'Furniture well maintained and clean' => [],
                    'Security' => [
                        'Cameras operational',
                        'Magnetic locks operational',
                        'Badge access operational',
                        'Panic buttons operational',
                        'Door chime operational',
                        'Ambulance entry panel operational',
                        'Appropriate exits secured',
                    ],
                    'Water Heater Set Appropriately (<120 F)' => [],
                    'Nothing in cabinets under sink' => [],
                    'General Cleanliness / No clutter' => [],
                ],
            ],

            'emergency_center' => [
                'name' => 'Emergency Center',
                'questions' => [
                    'Facility License displayed and UTD' => [],
                    'Regulatory signage' => [
                        'Patient rights',
                        'Complaints',
                        'Abuse/neglect',
                        'HIPAA',
                    ],
                    'Crash cart equipment checked off' => [],
                    'All department equipment in working order' => [],
                    'Unused equipment labeled clean and ready to use' => [],
                    'Linen stored in clean utility room on linen cart' => [],
                    'Linen cart has cover/bottom barrier in place' => [],
                    'Appropriate behavioral expectations' => [
                        'Front Office courtesy when greeting',
                        'All staff wearing name badges',
                        'RT(R) wearing radiation dosimeter badges',
                        'Staff knock on door before entering',
                        'Appropriate dress code',
                    ],
                    'Appropriate staffing' => [],
                    'Nutrition' => [
                        'Filter change and service date noted on ice machine',
                        'Service date noted on coffee machine',
                        'No food expired',
                        'No cardboard boxes',
                    ],
                    'Overall cleanliness and organization' => [],
                    'All temp logs UTD — refrigerators, warmers' => [
                        'Nutrition',
                        'Lab',
                        'Pharmacy',
                    ],
                    'Facility Manager/MD Documentation' => [
                        'Facility Meeting Minutes UTD',
                        'Infection Control Meeting Minutes present/signed by MD',
                        'Fire Extinguisher Monthly Documentation',
                        'Mock Code every quarter',
                        'Fire Drill Every Quarter',
                        'Facility Manager QAPI UTD',
                    ],
                    'Medical waste labeled/stored correctly' => [],
                    'Nurses station' => [
                        'P&P manuals',
                        'MSDS',
                        'Appropriate forms',
                        'No food drink or lotion',
                        'No unsecured sharps',
                    ],
                ],
            ],

            'pharmacy' => [
                'name' => 'Pharmacy',
                'questions' => [
                    'All pharmacy stock stored appropriately' => [],
                    'Nursing staff roster signed and posted' => [],
                    'No unsecured medications' => [
                        'Overflow cabinet locked',
                        'All narcotics in Omnicell',
                    ],
                    'Multiuse vials dated appropriately' => [],
                    'License/certificates displayed and UTD' => [
                        'Pharmacy License',
                        'DEA Certificate',
                        'DPS Certificate',
                        'Pharmacist License',
                    ],
                    'Daily narcotic count performed' => [],
                    'Discrepancies reviewed and resolved' => [],
                    'Overall cleanliness and organization' => [],
                ],
            ],

            'lab' => [
                'name' => 'Lab',
                'questions' => [
                    'All lab stock stored appropriately' => [],
                    'Lab equipment clean and functioning correctly' => [],
                    'Licenses/certificates displayed and UTD' => [
                        'CLIA',
                        'Reference lab CLIA',
                        'COLA',
                    ],
                    'Specimens labeled' => [],
                    'Specimens discarded or on rocker' => [],
                    'Lab stock in refrigerator labeled as QC\'d or Pending QC' => [],
                    'Different lot numbers stored separately' => [],
                    'All QC logs filled out and UTD' => [
                        'Daily',
                        'Monthly',
                    ],
                    'Overall cleanliness and organization' => [],
                ],
            ],

            'radiology' => [
                'name' => 'Radiology Suite',
                'questions' => [
                    'XR equipment functioning appropriately' => [],
                    'XR weekly QC UTD' => [],
                    'CT equipment functioning appropriately' => [],
                    'CT daily QC UTD' => [],
                    'US equipment functioning appropriately' => [],
                    'PM documented appropriately' => [
                        'XR — annual',
                        'CT — quarterly',
                        'Effector — annual',
                    ],
                    'US TV probe stored appropriately (cover)' => [],
                    'CT contrast locked' => [],
                    'No excess contrast on Power Injector/floors' => [],
                    'Radiation dosimeter reports UTD (quarterly)' => [],
                    'Lead inspections UTD (quarterly)' => [],
                    'Radiation registration certificate displayed' => [],
                    '"Notice to Employees" displayed' => [],
                    'Physicist Reports' => [
                        'Shield Design',
                        'Shield Validation',
                        'XR dosing physicist report — annual',
                        'CT dosing physicist report — annual',
                    ],
                    'Overall cleanliness and organization' => [],
                ],
            ],

            'documentation' => [
                'name' => 'Documentation',
                'questions' => [
                    'Employee files UTD — Audit new employees' => [],
                    'Chart audit validations performed' => [],
                    'MOT Audit — appropriate documentation' => [],
                    'Call back log complete' => [],
                    'Lab send-out log complete and UTD' => [],
                    'Eye wash station log complete and UTD' => [],
                    'Facility QAPI UTD' => [],
                    'Complaint process in place' => [],
                    'Patient Surveys being captured' => [],
                ],
            ],

            'education' => [
                'name' => 'Education',
                'questions' => [
                    'Does the staff have any questions about QAPI?' => [],
                    'Does the staff have any questions about equipment?' => [],
                    'Does the staff have any questions about patient flow or SignatureCare processes?' => [],
                    'Does the staff have any questions about caring for specialty populations?' => [],
                    'Does the Nurse Manager have any educational needs or requests?' => [],
                    'Was any other education completed during the visit?' => [],
                ],
            ],
        ];

        $sectionOrder = 0;

        foreach ($checklist as $sectionKey => $sectionData) {
            $sectionOrder = $sectionOrder + 1;

            // Education asks "any questions?", so "No" is the normal answer
            // there and never creates an issue.
            $defaultAnswer = 'yes';
            $createsIssue = true;

            if ($sectionKey === 'education') {
                $defaultAnswer = 'no';
                $createsIssue = false;
            }

            $section = ChecklistSection::create([
                'section_key' => $sectionKey,
                'section_name' => $sectionData['name'],
                'sort_order' => $sectionOrder,
                'default_answer' => $defaultAnswer,
            ]);

            $questionOrder = 0;

            foreach ($sectionData['questions'] as $questionText => $subQuestions) {
                $questionOrder = $questionOrder + 1;

                $question = ChecklistQuestion::create([
                    'checklist_section_id' => $section->id,
                    'text' => $questionText,
                    'creates_issue' => $createsIssue,
                    'sort_order' => $questionOrder,
                ]);

                $subQuestionOrder = 0;

                foreach ($subQuestions as $subQuestionText) {
                    $subQuestionOrder = $subQuestionOrder + 1;

                    ChecklistQuestion::create([
                        'checklist_section_id' => $section->id,
                        'parent_id' => $question->id,
                        'text' => $subQuestionText,
                        'creates_issue' => $createsIssue,
                        'sort_order' => $subQuestionOrder,
                    ]);
                }
            }
        }
    }
}
