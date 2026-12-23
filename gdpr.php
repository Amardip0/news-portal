<?php
require_once __DIR__ . '/config/database.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GDPR Compliance - News Hub</title>
    <?= nh_render_seo_meta([
        'title'       => 'GDPR Compliance — NewsHub India',
        'description' => 'Information on user privacy rights, data handling, and GDPR compliance on NewsHub India.',
        'url'         => nh_seo_url('gdpr.php'),
    ]) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#F0F7F1] min-h-screen flex flex-col">
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8 max-w-4xl flex-grow">
        <div class="bg-white rounded-2xl shadow-md p-8 border border-[#d6e8d9]">
            <h1 class="text-3xl font-bold text-[#134E5E] mb-6">GDPR Compliance</h1>
            <p class="text-gray-600 mb-6">Last updated: <?= date('F d, Y') ?></p>

            <div class="space-y-6">
                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">1. Introduction</h2>
                    <p class="text-gray-600">News Hub is committed to ensuring the security and protection of the personal information that we process, and to provide a compliant and consistent approach to data protection. We have always had a robust and effective data protection program in place which complies with existing law and abides by the data protection principles.</p>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">2. GDPR Principles</h2>
                    <p class="text-gray-600">We adhere to the principles of GDPR which require that personal data shall be:</p>
                    <ul class="list-disc list-inside text-gray-600 ml-4 mt-2">
                        <li>Processed lawfully, fairly and transparently</li>
                        <li>Collected for specified, explicit and legitimate purposes</li>
                        <li>Adequate, relevant and limited to what is necessary</li>
                        <li>Accurate and kept up to date</li>
                        <li>Stored only as long as necessary</li>
                        <li>Processed in an appropriate manner to maintain security</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">3. Your Rights Under GDPR</h2>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Access</h4>
                                <p class="text-sm text-gray-600">You have the right to request copies of your personal data.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Rectification</h4>
                                <p class="text-sm text-gray-600">You have the right to request correction of inaccurate data.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Erasure</h4>
                                <p class="text-sm text-gray-600">You have the right to request deletion of your personal data.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Restrict Processing</h4>
                                <p class="text-sm text-gray-600">You have the right to request restriction of processing your data.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Data Portability</h4>
                                <p class="text-sm text-gray-600">You have the right to request transfer of your data to another organization.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Right to Object</h4>
                                <p class="text-sm text-gray-600">You have the right to object to our processing of your personal data.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">4. Data We Collect</h2>
                    <p class="text-gray-600">We collect and process the following types of personal data:</p>
                    <ul class="list-disc list-inside text-gray-600 ml-4 mt-2">
                        <li>Identity Data (name, username)</li>
                        <li>Contact Data (email address)</li>
                        <li>Technical Data (IP address, browser type)</li>
                        <li>Usage Data (how you use our website)</li>
                        <li>Marketing and Communications Data (your preferences)</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">5. Lawful Basis for Processing</h2>
                    <p class="text-gray-600">We process your personal data under the following lawful bases:</p>
                    <ul class="list-disc list-inside text-gray-600 ml-4 mt-2">
                        <li><strong>Consent:</strong> You have given clear consent for us to process your personal data</li>
                        <li><strong>Contract:</strong> Processing is necessary for a contract with you</li>
                        <li><strong>Legal Obligation:</strong> Processing is necessary for compliance with the law</li>
                        <li><strong>Legitimate Interests:</strong> Processing is necessary for our legitimate interests</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">6. Data Security</h2>
                    <p class="text-gray-600">We have implemented appropriate security measures to prevent your personal data from being accidentally lost, used or accessed in an unauthorized way, altered or disclosed. We limit access to your personal data to those employees, agents, contractors and other third parties who have a business need to know.</p>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">7. Data Retention</h2>
                    <p class="text-gray-600">We will only retain your personal data for as long as necessary to fulfill the purposes we collected it for, including for the purposes of satisfying any legal, accounting, or reporting requirements.</p>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">8. Making a Complaint</h2>
                    <p class="text-gray-600">If you wish to make a complaint about how we process your personal data, please contact us first. You also have the right to lodge a complaint with the supervisory authority in your country.</p>
                </section>

                <section>
                    <h2 class="text-xl font-semibold text-gray-800 mb-3">9. Contact Us</h2>
                    <p class="text-gray-600">If you have any questions about our GDPR compliance or wish to exercise any of your rights, please contact us at:</p>
                    <p class="text-[#134E5E] font-medium mt-2">privacy@amardip.me</p>
                </section>
            </div>
        </div>
    </div>

    <div class="container mx-auto px-4">
        <?php include __DIR__ . '/includes/footer.php'; ?>
    </div>
    <script>if (typeof feather !== 'undefined') { feather.replace(); }</script>
</body>
</html>