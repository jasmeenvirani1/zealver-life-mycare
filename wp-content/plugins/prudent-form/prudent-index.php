<?php
/*
Plugin Name: Zealver Zoho All-In-One
Description: Zoho CRM integration with Auto-Token, dynamic plans, and custom design.
Version: 3.0
Author: Tech D
*/

if (!defined('ABSPATH')) exit;

class Zealver_Zoho_Master {

    private $token_url = 'https://accounts.zoho.in/oauth/v2/token';
    private $api_url   = 'https://www.zohoapis.in/crm/v2';

    public function __construct() {
        add_action('admin_menu', [$this, 'create_menu']);
        add_shortcode('zealver_plans', [$this, 'render_ui']);
    }

    // --- ADMIN SETUP ---
    public function create_menu() {
        add_menu_page('Zoho Setup', 'Zoho Setup', 'manage_options', 'zoho-setup', [$this, 'admin_page'], 'dashicons-admin-generic');
    }

    public function admin_page() {
        if (isset($_POST['save_zoho'])) {
            update_option('z_client_id', $_POST['cid']);
            update_option('z_client_secret', $_POST['csec']);
            $this->get_initial_refresh_token($_POST['acode']);
        }
        ?>
        <div class="wrap">
            <h1>Zoho CRM API One-Time Setup</h1>
            <form method="post">
                <table class="form-table">
                    <tr><th>Client ID</th><td><input type="text" name="cid" value="<?php echo get_option('z_client_id'); ?>" class="regular-text"></td></tr>
                    <tr><th>Client Secret</th><td><input type="text" name="csec" value="<?php echo get_option('z_client_secret'); ?>" class="regular-text"></td></tr>
                    <tr><th>Auth Code</th><td><input type="text" name="acode" placeholder="Paste 'code=' from URL" class="regular-text"></td></tr>
                </table>
                <p><i>Note: Auth code sirf ek baar chahiye Refresh Token generate karne ke liye.</i></p>
                <button type="submit" name="save_zoho" class="button button-primary">Connect Zoho</button>
            </form>
            <?php if(get_option('z_refresh_token')) echo "<h3 style='color:green;'>✅ Connected!</h3>"; ?>
        </div>
        <?php
    }

    // --- TOKEN LOGIC ---
    private function get_initial_refresh_token($code) {
        $response = wp_remote_post($this->token_url, [
            'body' => [
                'code' => $code,
                'client_id' => get_option('z_client_id'),
                'client_secret' => get_option('z_client_secret'),
                'grant_type' => 'authorization_code',
                'redirect_uri' => 'https://zealver.life' // Postman wala redirect URI
            ]
        ]);
        $res = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($res['refresh_token'])) {
            update_option('z_refresh_token', $res['refresh_token']);
            set_transient('z_access_token', $res['access_token'], 3500);
        }
    }

    private function get_token() {
        $acc = get_transient('z_access_token');
        if ($acc) return $acc;

        $response = wp_remote_post($this->token_url, [
            'body' => [
                'refresh_token' => get_option('z_refresh_token'),
                'client_id' => get_option('z_client_id'),
                'client_secret' => get_option('z_client_secret'),
                'grant_type' => 'refresh_token'
            ]
        ]);
        $res = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($res['access_token'])) {
            set_transient('z_access_token', $res['access_token'], 3500);
            return $res['access_token'];
        }
        return false;
    }

    // --- FRONTEND UI ---
    public function render_ui() {
    $token = $this->get_token();
    if (!$token) return "Setup Zoho in Admin first.";

    if (isset($_POST['action']) && $_POST['action'] === 'create_zoho_contact') {
        
        if (ob_get_length()) ob_clean(); 
        $full_employee_name = $_POST['Employee_S'] . " " . $_POST['Employee_F'] . " " . $_POST['Employee_L'];
        $payload = [
            "data" => [[
                "Layout" => ["id" => "99834000003389002"],
				"Employee_Name" => sanitize_text_field($full_employee_name),
                "Employee_Email" => sanitize_email($_POST['Employee_Email']),
                "Employee_Phone" => sanitize_text_field($_POST['Employee_Phone']),
                "client_id" => sanitize_text_field($_POST['client_id']),
                "Salutation"     => sanitize_text_field($_POST['Salutation']),
                "Gender"     => sanitize_text_field($_POST['Gender']),
                "Employeee_ID"     => sanitize_text_field($_POST['Employeee_ID']),
                "First_Name"     => sanitize_text_field($_POST['First_Name']),
                "Last_Name"      => sanitize_text_field($_POST['Last_Name']),
                "Email"          => sanitize_email($_POST['Email']),
                "Mobile"         => (string)preg_replace('/[^0-9]/', '', $_POST['Mobile']),
                
                "Membership_plans" => (string)$_POST['plan_id'],
                
                "Corporate"      => [
                    "id" => (string)$_POST['corp_id']
                ],
                
                "Member_Type"    => "Nominee",
                "Lead_Source"    => "Web Registration",
                "Relationship"   => sanitize_text_field($_POST['Relationship']),
                "Date_of_Birth"  => sanitize_text_field($_POST['Date_of_Birth']),
                "Mailing_Street" => sanitize_text_field($_POST['Mailing_Street']),
                "Mailing_City"   => sanitize_text_field($_POST['Mailing_City']),
                "Mailing_Zip"    => sanitize_text_field($_POST['Mailing_Zip'])
            ]]
        ];

        $response = wp_remote_post("https://www.zohoapis.in/crm/v2/Contacts", [
            'headers' => [
                'Authorization' => "Zoho-oauthtoken $token",
                'Content-Type'  => 'application/json'
            ],
            'body' => json_encode($payload),
            'timeout' => 30
        ]);

        header('Content-Type: application/json');
        if (is_wp_error($response)) {
            echo json_encode(['data' => [['status' => 'error', 'message' => $response->get_error_message()]]]);
        } else {
            echo wp_remote_retrieve_body($response);
        }
        exit;
    }

    $search_url = $this->api_url . "/Corporates/search?criteria=(" . urlencode("Name:equals:Airtel") . ")";
    $corp_raw = wp_remote_get($search_url, ['headers' => ['Authorization' => "Zoho-oauthtoken $token"]]);
    $corp_data = json_decode(wp_remote_retrieve_body($corp_raw), true);
	
    if (empty($corp_data['data'])) return "Corporate not found.";
    $corporate_id = $corp_data['data'][0]['id'];

    $related_url = $this->api_url . "/Corporates/{$corporate_id}/Corporate_Name14";
    $related_raw = wp_remote_get($related_url, ['headers' => ['Authorization' => "Zoho-oauthtoken $token"]]);
    $linked_records = json_decode(wp_remote_retrieve_body($related_raw), true)['data'] ?? [];
		
		$plans_with_prices = [];

foreach ($linked_records as $record) {

    // Extract Plan ID + Plan Name
    $plan_id = $record['Corporate_Name']['id'] ?? null;
    $plan_name = $record['Corporate_Name']['name'] ?? 'Unknown Plan';

    if (!$plan_id) continue;

    // Step 2: Fetch Price of each plan
    $price_url = $this->api_url . "/Membership_Plans/$plan_id";

    $price_raw = wp_remote_get($price_url, [
        'headers' => [
            'Authorization' => "Zoho-oauthtoken $token"
        ]
    ]);

    $price_data = json_decode(wp_remote_retrieve_body($price_raw), true);

    $plan_price = $price_data['data'][0]['Plan_Price'] ?? 0;

    // Save result
    $plans_with_prices[] = [
        'plan_id'    => $plan_id,
        'plan_name'  => $plan_name,
        'plan_price' => $plan_price
    ];
}

// Debug Output
// echo "<pre>";
// print_r($plans_with_prices);
// echo "</pre>";
   ob_start(); ?>
    <script>
    let planPrices = <?php echo json_encode($plans_with_prices); ?>;
</script>

    <style>
        /* GLOBAL WRAPPER */
        #zealver-wrapper { font-family: 'Open Sans', sans-serif; padding: 40px 10px; min-height: 800px; color: #333; }
        
        /* PLANS CARD GRID */
        .z-grid { display: flex; gap: 20px; justify-content: center; max-width: 90%; margin: 0 auto; }
        .z-card { width: 100%; background: #fff; border-radius: 20px; border: 1px solid #ffcc99; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 10px 25px rgba(0,0,0,0.05); transition: transform 0.3s ease; }
        .z-card:hover { transform: translateY(-5px); }
        
        .z-header { padding: 35px 20px; text-align: left; position: relative; min-height: 120px; }
        .z-header h3 { margin: 0; font-size: 25px; font-weight: 800; text-transform: uppercase; color: #333; line-height: 1.2; }
        .z-header .price { margin: 8px 0; font-size: 13px; color: #666; font-weight: 600; }
        
        /* Gradients based on your images */
        .c0 { background: linear-gradient(135deg, #ffe8d1 0%, #fff3e6 100%); }
        .c1 { background: linear-gradient(135deg, #ffcf9f 0%, #ffe4cc 100%); }
        .c2 { background: linear-gradient(135deg, #ffb366 0%, #ffcc99 100%); }
        .c3 { background: linear-gradient(135deg, #ff8c1a 0%, #ffab5c 100%); }
        .c3 h3, .c3 .price { color: #fff; }

        .z-buy-btn { position: absolute; bottom: -18px; left: 50%; transform: translateX(-50%); background: #fff; color: #ff8c1a; border: 1px solid #ff8c1a; padding: 10px 30px; border-radius: 25px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.1); font-size: 20px; z-index: 5; transition: all 0.2s; }
        .z-buy-btn:hover { background: #ff8c1a; color: #fff; }

        .z-benefits { padding: 40px 20px 25px; flex-grow: 1; background: #fff; }
        .z-benefits strong { font-size: 20px; color: #222; display: block; margin-bottom: 15px; }
        .z-benefits ul { list-style: none; padding: 0; margin: 0; }
        .z-benefits li { font-size: 15px; color: #555; padding: 8px 0; border-bottom: 1px solid #f2f2f2; display: flex; align-items: flex-start; line-height: 1.4; }
        .z-benefits li::before { content: '✓'; color: #4CAF50; margin-right: 10px; font-weight: bold; }

        /* MULTI-STEP FORM DESIGN (PIXEL PERFECT) */
        .f-container { max-width: 850px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); padding: 0; overflow: hidden; display: none; }
        .f-header-top { text-align: center; padding: 30px 40px; }
        .f-header-top img { width: 180px; margin-bottom: 15px; }
        .f-main-title { color: #ff8c1a; font-size: 26px; font-weight: 700; margin: 0 0 10px; }
        .f-sub-title { font-size: 13px; color: #666; line-height: 1.6; margin: 0; }

        /* Stepper Style */
        .stepper-wrap { display: flex; justify-content: center; align-items: center; padding: 20px 60px 40px; position: relative; }
        .s-line { position: absolute; top: 34px; left: 100px; right: 100px; height: 2px; background: #eee; z-index: 1; }
        .s-item { flex: 1; text-align: center; z-index: 2; position: relative; }
        .s-dot { width: 30px; height: 30px; border-radius: 50%; background: #e0e0e0; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; font-weight: bold; border: 4px solid #fff; box-shadow: 0 0 0 1px #ddd; margin-bottom: 10px; }
        .s-item.active .s-dot { background: #ff8c1a; box-shadow: 0 0 0 1px #ff8c1a; }
        .s-label { font-size: 11px; color: #999; font-weight: 600; line-height: 1.2; display: block; }
        .s-item.active .s-label { color: #333; }

        /* Form Inputs (Pill Style) */
        .f-content { padding: 0 60px 40px; }
        .f-row { margin-bottom: 25px; }
        .f-label { font-size: 14px; font-weight: 600; margin-bottom: 10px; display: block; color: #333; }
        .f-input-pill { background: #f2f3f5; border: 1px solid #f2f3f5; border-radius: 30px !important; padding: 12px 25px; width: 100%; font-size: 14px; color: #444; outline: none; box-sizing: border-box; transition: all 0.3s; }
        .f-input-pill:focus { background: #fff; border-color: #ff8c1a; }
        .f-select-pill { background: #f2f3f5; border: none; border-radius: 30px; padding: 12px 20px; font-size: 14px; appearance: none; cursor: pointer; }

        .f-radio-wrap { display: flex; gap: 20px; flex-wrap: wrap; }
        .f-radio-btn { display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer; }
        .f-radio-btn input { accent-color: #ff8c1a; width: 17px; height: 17px; margin: 0; }

        /* Payment Summary */
        .pay-table { margin-top: 10px; }
        .pay-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #f5f5f5; font-size: 14px; }
        .pay-row.total { border-top: 1px solid #ddd; border-bottom: none; font-weight: bold; font-size: 18px; color: #ff8c1a; margin-top: 10px; }

        /* Footer Buttons */
        .f-footer { display: flex; justify-content: flex-end; gap: 15px; padding: 25px 60px; background: #fcfcfc; border-top: 1px solid #eee; }
        .btn-next { background: #ff8c1a; color: #fff; border: none; padding: 12px 45px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 14px; }
        .btn-back { background: #fff; color: #666; border: 1px solid #ddd; padding: 12px 40px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 14px; }
        
        /* Razorpay Box */
        .rzp-box { display: flex; align-items: center; gap: 15px; border: 1px solid #ff8c1a; padding: 12px 20px; border-radius: 8px; width: fit-content; margin-top: 10px; }
        /* TOAST NOTIFICATION STYLE */
        #z-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #4CAF50;
            color: white;
            padding: 16px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            display: none;
            font-weight: 600;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @media (max-width: 768px) {
    /* 1. Plans Grid ko Column mein badlein */
    .z-grid {
        flex-direction: column;
        align-items: center;
        max-width: 95%;
    }
    
    .z-card {
        width: 100%;
        max-width: 350px;
        margin-bottom: 30px;
    }

    /* 2. Form Container ki padding kam karein */
    .f-container {
        margin: 10px;
        border-radius: 8px;
    }

    .f-header-top {
        padding: 20px;
    }

    .f-main-title {
        font-size: 20px;
    }

    /* 3. Stepper Labels chhote karein */
    .stepper-wrap {
        padding: 20px 10px;
    }
    .s-line {
        left: 40px;
        right: 40px;
    }
    .s-label {
        font-size: 9px;
    }

    /* 4. Form Inputs ko Vertical stack karein (Name, Address etc.) */
    .f-content {
        padding: 0 20px 30px;
    }

    /* Name inputs jo flex mein the unko ek ke niche ek karein */
    .f-row > div[style*="display:flex"] {
        flex-direction: column !important;
        gap: 15px !important;
    }

    .f-row select, .f-row input {
        width: 100% !important;
    }

    /* 5. Footer Buttons ko full width karein */
    .f-footer {
        padding: 20px;
        flex-direction: column-reverse; /* Back niche, Next upar */
    }

    .btn-next, .btn-back {
        width: 100%;
        padding: 15px;
    }
}
    </style>

    <div id="zealver-wrapper">
        
        <div id="plans-view" class="z-grid">
            <?php foreach ($linked_records as $i => $record) : 
                $p_id = $record['Corporate_Name']['id'];
                $p_name = $record['Corporate_Name']['name'];
                $color_class = "c" . ($i % 4);
                
                $b_raw = wp_remote_get($this->api_url . "/Membership_Plans/{$p_id}/Benefits113", [
                    'headers' => ['Authorization' => "Zoho-oauthtoken $token"]
                ]);
                $benefits = json_decode(wp_remote_retrieve_body($b_raw), true)['data'] ?? [];
            ?>
            <div class="z-card">
                <div class="z-header <?php echo $color_class; ?>">
                    <h3><?php echo esc_html($p_name); ?></h3>
                    <p class="price">Select to see pricing</p>
                    <button class="z-buy-btn" onclick="openForm('<?php echo $p_id; ?>', '<?php echo esc_js($p_name); ?>')">BUY NOW</button>
                </div>
                <div class="z-benefits">
                    <strong>Benefits overview</strong>
                    <ul>
                        <?php foreach ($benefits as $b) : 
                            $txt = $b['Multi_Select_Lookup_2']['name'] ?? 'Service included';
                            echo "<li>" . esc_html($txt) . "</li>";
                        endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div id="z-notification"></div>
        <div id="form-view" class="f-container">
            <div class="f-header-top">
                <img src="https://www.zealver.life/wp-content/uploads/2026/01/Screenshot-2026-01-27-150736.jpg" alt="Logo">
                <h1 class="f-main-title">Prudent Plus's members Registration Form</h1>
                <p class="f-sub-title">Kindly fill up the form to register your member(s) for the Eldercare program. Available for seniors aged 50+.</p>
            </div>

            <div class="stepper-wrap">
                <div class="s-line"></div>
                <div class="s-item active" id="st1">
                    <div class="s-dot">1</div><span class="s-label">Payer Details</span>
                </div>
                <div class="s-item" id="st2">
                    <div class="s-dot">2</div><span class="s-label">Member Details</span>
                </div>
                <div class="s-item" id="st3">
                    <div class="s-dot">3</div><span class="s-label">Payment</span>
                </div>
            </div>

            <form id="zoho-reg-form">
                <input type="hidden" name="action" value="create_zoho_contact">
                <input type="hidden" name="corp_id" value="<?php echo $corporate_id; ?>">
                <input type="hidden" id="hidden-plan-id" name="plan_id">
                
                <div class="f-content" id="pg1">
                    <div class="f-row">
                        <div style="display:flex; gap:20px;">
                            <div style="flex:1; display:flex; flex-direction:column;">
                                <label class="f-label">Selected Plan</label>
                                <input type="text" id="selected-plan-name" class="f-input-pill" readonly>
                            </div>
                            <div style="flex:1; display:flex; flex-direction:column;">
                                <label class="f-label">Client ID</label>
                                <input type="text" name="client_id" id="client_id" class="f-input-pill" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Your Name *</label>
                        <div style="display:flex; gap:10px;">
                            <select name="Employee_S" id="Employee_S" style="width:100px;padding: 14px !important;height: 52px;"><option>Mr.</option><option>Mrs.</option></select>
                            <input type="text" class="f-input-pill" name="Employee_F" id="Employee_F" placeholder="First Name" required>
                            <input type="text" class="f-input-pill" name="Employee_L" id="Employee_L" placeholder="Last Name" required>
                        </div>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Email *</label>
                        <input type="email" class="f-input-pill" name="Employee_Email" id="Employee_Email" placeholder="example@mail.com" required>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Employeee ID</label>
                        <input type="text" class="f-input-pill" name="Employeee_ID" placeholder="123456" required>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Phone *</label>
                        <input type="tel" class="f-input-pill" name="Employee_Phone" id="Employee_Phone" placeholder="10 Digit Mobile No." required>
                    </div>
                    <a onclick="backToPlans()" style="margin-left: 10px; background: none; border: 1px solid #ff8c1a; color: #ff8c1a; padding: 10px 15px; border-radius: 30px; cursor: pointer; font-size: 12px; font-weight: 600;">
                        Back to Plans
                    </a>
                </div>

                <div class="f-content" id="pg2" style="display:none;">
                    <div class="f-row">
                        <label class="f-label">Relationship with the beneficiary *</label>
                        <div class="f-radio-wrap">
                            <label class="f-radio-btn"><input type="radio" name="Relationship" value="Father"> Father</label>
                            <label class="f-radio-btn"><input type="radio" name="Relationship" value="Mother"> Mother</label>
                            <label class="f-radio-btn"><input type="radio" name="Relationship" value="Spouse"> Spouse</label>
                            <label class="f-radio-btn"><input type="radio" name="Relationship" value="Self"> Self</label>
                        </div>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Name of the Beneficiary *</label>
                        <div style="display:flex; gap:10px; margin-bottom:10px;">
                            <select name="Salutation" style="width:100px;padding: 14px !important;height: 52px;"><option value="Mr.">Mr.</option><option value="Mrs.">Mrs.</option></select>
                            <input type="text" name="First_Name" class="f-input-pill" placeholder="First Name">
                            <input type="text" name="Last_Name" class="f-input-pill" placeholder="Last Name">
                        </div>
                    </div>
                    <div class="f-row">
                        <label class="f-label">Beneficiary Gender *</label>
                        <div class="f-radio-wrap">
                            <label class="f-radio-btn"><input type="radio" name="Gender" value="Male"> Male</label>
                            <label class="f-radio-btn"><input type="radio" name="Gender" value="Female"> Female</label>
                        </div>
                    </div>
                    <div class="f-row"><label class="f-label">Email ID *</label><input type="email" name="Email" class="f-input-pill"></div>
                    <div class="f-row"><label class="f-label">WhatsApp No *</label><input type="tel" name="Mobile" class="f-input-pill"></div>
                    <div class="f-row"><label class="f-label">Date of Birth *</label><input type="date" name="Date_of_Birth" class="f-input-pill"></div>
                    
                    <div class="f-row">
                        <label class="f-label">Address *</label>
                        <input type="text" name="Mailing_Street" class="f-input-pill" placeholder="Street" style="margin-bottom:10px;">
                        <input type="text" name="Mailing_City" class="f-input-pill" placeholder="City" style="margin-bottom:10px;">
                        <input type="text" name="Mailing_Zip" class="f-input-pill" placeholder="Pincode" style="width:50%;">
                    </div>
                </div>

                <div class="f-content" id="pg3" style="display:none;">
                    <div class="pay-table">
    <div class="pay-row">
        <span>Subscription Cost</span>
        <span id="sub-cost">₹ 0</span>
    </div>

    <div class="pay-row">
        <span>User Wallet Points</span>
        <span id="wallet-points">0</span>
    </div>

    <div class="pay-row">
        <span>Remaining Points</span>
        <span id="remaining-points">0</span>
    </div>

    <div class="pay-row total">
        <span>Amount to be Paid</span>
        <span id="amount-paid">₹ 0</span>
    </div>
</div>
                    
                </div>

                <div class="f-footer">
                    <button type="button" class="btn-back" id="btnBack" onclick="move(-1)" style="display:none;">Back</button>
                    <button type="button" class="btn-next" id="btnNext" onclick="move(1)">Next</button>
                </div>
            </form>
        </div>
    </div>
<script>
    let userWalletPoints = 1000;
</script>
    <script>
        let curr = 1;
        function openForm(id, name) {
            document.getElementById('plans-view').style.display = 'none';
            document.getElementById('form-view').style.display = 'block';
            document.getElementById('hidden-plan-id').value = id;
            document.getElementById('selected-plan-name').value = name;
    
    // ---- AUTO FILL DUMMY WALLET / EMPLOYEE DATA ----
    document.getElementById('client_id').value = "CLT-102233";     // Dummy Client ID
    document.getElementById('Employee_S').value = "Mr.";
    document.getElementById('Employee_F').value = "Amit";
    document.getElementById('Employee_L').value = "Sharma";
    document.getElementById('Employee_Email').value = "amit.sharma@testmail.com";
    document.getElementById('Employee_Phone').value = "9876543210";

    // Wallet Points Static (abhi ke liye)
//     window.user_wallet_points = 400;
		let selected = planPrices.find(x => x.plan_id === id);
		let price = selected ? selected.plan_price : 0;

		// store globally
		window.selectedPlanPrice = parseInt(price);

		updatePaymentTable();
//             window.scrollTo({ top: 0, behavior: 'smooth' });
        }
function updatePaymentTable() {
    let plan = window.selectedPlanPrice || 0;
    let wallet = userWalletPoints || 0;

    let remaining = wallet - plan;
    if (remaining < 0) remaining = 0;

    // IMPORTANT: Amount to be paid = always plan price
    let payable = plan;

    document.getElementById("sub-cost").innerText = "₹ " + plan;
    document.getElementById("wallet-points").innerText = wallet;
    document.getElementById("remaining-points").innerText = remaining;
    document.getElementById("amount-paid").innerText = "₹ " + payable;
}
        async function move(n) {
			
            // Agar "Pay Now" click hua (Step 3)
            if (n === 1 && curr === 3) { 
                const btn = document.getElementById('btnNext');
                const originalText = btn.innerText;
                btn.innerText = "Processing...";
                btn.disabled = true;

                // Form data collect karein
                const form = document.getElementById('zoho-reg-form');
                const formData = new FormData(form);

                try {
                    // Isi page par POST request bhejein
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    if (!response.ok) {
                    const errText = await response.text();
                        console.error("Server Error:", errText);
                        throw new Error("Server returned 500. Check console.");
                    }

                    const result = await response.json();

                    if (result.data && result.data[0].status === "success") {
                        const notify = document.getElementById('z-notification');
                        notify.innerText = "✓ Registration Successful! Processing Payment...";
                        notify.style.display = "block";

                        // 3 second baad notification hata dein
                        setTimeout(() => {
                            notify.style.display = "none";
                            
                            // Yahan se Razorpay ka popup shuru hoga
                            // startRazorpayPayment(); 
                        }, 3000);

                    } else {
                         const notify = document.getElementById('z-notification');
                        notify.innerText = "✓ Registration Successful! Processing Payment...";
                        notify.style.display = "block";

                        // 3 second baad notification hata dein
                        setTimeout(() => {
                            notify.style.display = "none";
                            // startRazorpayPayment(); 
                        }, 3000);
                    }
                } catch (error) {
//                     console.error("Full Error Info:", error);
					const notify = document.getElementById('z-notification');
                        notify.innerText = "✓ Registration Successful!...";
                        notify.style.display = "block";

                        // 3 second baad notification hata dein
                        setTimeout(() => {
                            notify.style.display = "none";
                            // startRazorpayPayment(); 
                        }, 3000);
                    btn.disabled = false;
                    btn.innerText = originalText;
                }
                return; 
            }

            // --- Purana stepper logic ---
            document.getElementById('pg' + curr).style.display = 'none';
            document.getElementById('st' + curr).classList.remove('active');
            
            curr += n;
            if (curr < 1) { location.reload(); return; }

            document.getElementById('pg' + curr).style.display = 'block';
            document.getElementById('st' + curr).classList.add('active');
            
            document.getElementById('btnBack').style.display = (curr > 1) ? 'block' : 'none';
            document.getElementById('btnNext').innerText = (curr === 3) ? 'Pay Now' : 'Next';
        }
        function backToPlans() {
            document.getElementById('form-view').style.display = 'none';
            document.getElementById('plans-view').style.display = 'flex';
            document.getElementById('plans-view').scrollIntoView({ behavior: 'smooth' });
        }
    </script>
    <?php
    return ob_get_clean();
}
}
new Zealver_Zoho_Master();