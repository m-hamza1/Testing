-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Nov 22, 2025 at 01:33 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `esuite1`
--

-- --------------------------------------------------------

--
-- Table structure for table `forms`
--

CREATE TABLE `forms` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `form_json` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `forms`
--

INSERT INTO `forms` (`id`, `title`, `form_json`, `created_at`) VALUES
(14, 'HTML Code', '{\"type\":\"html\",\"content\":\"<!DOCTYPE html>\\r\\n<html lang=\\\"en\\\">\\r\\n<head>\\r\\n    <meta charset=\\\"UTF-8\\\">\\r\\n    <meta name=\\\"viewport\\\" content=\\\"width=device-width, initial-scale=1.0\\\">\\r\\n    <title>Patient Eligibility & Benefits Verification-Commercial<\\/title>\\r\\n    <style>\\r\\n        body {\\r\\n            background-color: #f0f0f0;\\r\\n            font-family: Arial, sans-serif;\\r\\n            display: flex;\\r\\n            justify-content: center;\\r\\n            padding: 20px;\\r\\n            margin: 0;\\r\\n        }\\r\\n        .form-container {\\r\\n            background-color: white;\\r\\n            width: 850px;\\r\\n            padding: 40px;\\r\\n            box-shadow: 0 0 10px rgba(0,0,0,0.1);\\r\\n            border: 1px solid #ccc;\\r\\n        }\\r\\n        .header {\\r\\n            display: flex;\\r\\n            justify-content: space-between;\\r\\n            align-items: flex-start;\\r\\n            margin-bottom: 20px;\\r\\n        }\\r\\n        .header-left {\\r\\n            padding-top: 20px;\\r\\n        }\\r\\n        .header-right {\\r\\n            text-align: right;\\r\\n        }\\r\\n        .logo-container {\\r\\n            display: flex;\\r\\n            align-items: center;\\r\\n            justify-content: flex-end;\\r\\n        }\\r\\n        .logo-image {\\r\\n            width: 50px;\\r\\n            height: 50px;\\r\\n            margin-right: 10px;\\r\\n        }\\r\\n        .company-name {\\r\\n            font-size: 24px;\\r\\n            font-weight: bold;\\r\\n            color: #4664a3;\\r\\n        }\\r\\n        .company-subtitle {\\r\\n            font-size: 16px;\\r\\n            color: #006666;\\r\\n            font-weight: bold;\\r\\n        }\\r\\n        .form-title {\\r\\n            text-align: center;\\r\\n            margin-bottom: 30px;\\r\\n        }\\r\\n        .form-title h2 {\\r\\n            text-decoration: underline;\\r\\n            margin: 0;\\r\\n            font-size: 20px;\\r\\n            font-weight: bold;\\r\\n        }\\r\\n        .form-row {\\r\\n            display: flex;\\r\\n            align-items: flex-end;\\r\\n            margin-bottom: 12px;\\r\\n        }\\r\\n        .form-row label {\\r\\n            margin-right: 10px;\\r\\n            white-space: nowrap;\\r\\n        }\\r\\n        .form-row input[type=\\\"text\\\"],\\r\\n        .form-row input[type=\\\"date\\\"],\\r\\n        .form-row input[type=\\\"email\\\"],\\r\\n        .form-row input[type=\\\"tel\\\"] {\\r\\n            border: none;\\r\\n            border-bottom: 1px solid #000;\\r\\n            flex-grow: 1;\\r\\n            outline: none;\\r\\n            padding: 2px 5px;\\r\\n        }\\r\\n        .form-row input[type=\\\"checkbox\\\"] {\\r\\n            margin-right: 5px;\\r\\n        }\\r\\n        .section-title {\\r\\n            font-weight: bold;\\r\\n            margin-top: 25px;\\r\\n            margin-bottom: 15px;\\r\\n            text-align: center;\\r\\n        }\\r\\n        .highlight {\\r\\n            background-color: yellow;\\r\\n            font-weight: bold;\\r\\n            padding: 5px;\\r\\n            display: block;\\r\\n            margin: 20px 0;\\r\\n            text-align: center;\\r\\n            line-height: 1.4;\\r\\n        }\\r\\n        .signature-row {\\r\\n            display: flex;\\r\\n            align-items: flex-end;\\r\\n            margin-top: 20px;\\r\\n        }\\r\\n        .signature-row label {\\r\\n            margin-right: 10px;\\r\\n        }\\r\\n        .signature-row input {\\r\\n            border: none;\\r\\n            border-bottom: 1px solid #000;\\r\\n            flex-grow: 1;\\r\\n            margin-right: 20px;\\r\\n        }\\r\\n    <\\/style>\\r\\n<\\/head>\\r\\n<body>\\r\\n    <div class=\\\"form-container\\\">\\r\\n        <!-- Header -->\\r\\n        <div class=\\\"header\\\">\\r\\n            <div class=\\\"header-left\\\">\\r\\n                <label><input type=\\\"checkbox\\\" name=\\\"form_data[in_network]\\\"> In-Network<\\/label>\\r\\n                <label style=\\\"margin-left: 15px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[out_of_network]\\\"> Out of Network<\\/label>\\r\\n            <\\/div>\\r\\n            <div class=\\\"header-right\\\">\\r\\n                <div class=\\\"logo-container\\\">\\r\\n                    <img src=\\\"placeholder-logo.png\\\" alt=\\\"Logo\\\" class=\\\"logo-image\\\">\\r\\n                    <div>\\r\\n                        <div class=\\\"company-name\\\">Preferred Physical Therapy<\\/div>\\r\\n                        <div class=\\\"company-subtitle\\\">Associates, Inc.<\\/div>\\r\\n                    <\\/div>\\r\\n                <\\/div>\\r\\n            <\\/div>\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Title -->\\r\\n        <div class=\\\"form-title\\\">\\r\\n            <h2>Patient Eligibility & Benefits Verification-Commercial<\\/h2>\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- PT\\/OT\\/SP Row -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <span style=\\\"margin-right: 10px;\\\">PT \\u2013 OT \\u2013 SP<\\/span>\\r\\n            <label>EVAL DATE:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[eval_date]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Rx DATE:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[rx_date]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Dr:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[doctor]\\\" style=\\\"flex-grow: 1.5;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Patient Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Last Name:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[last_name]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">First Name:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[first_name]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">DOB:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[dob]\\\" style=\\\"width: 150px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Email:<\\/label>\\r\\n            <input type=\\\"email\\\" name=\\\"form_data[email]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Phone #:<\\/label>\\r\\n            <input type=\\\"tel\\\" name=\\\"form_data[phone]\\\">\\r\\n            <label style=\\\"margin-left: 20px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[patient_is_subscriber]\\\"> Patient is the Subscriber<\\/label>\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Subscriber Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Subscriber\'s Name:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[subscriber_name]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">DOB:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[subscriber_dob]\\\" style=\\\"width: 120px;\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Relationship to Patient:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[relationship_to_patient]\\\" style=\\\"width: 150px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Insurance Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label style=\\\"font-weight: bold;\\\">Primary Insurance:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[primary_insurance]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Phone #:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[insurance_phone]\\\" style=\\\"width: 250px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>ID #:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[insurance_id]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Group #:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[insurance_group]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Effective:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[effective_date]\\\" style=\\\"width: 200px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Plan Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Plan Type:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[plan_type]\\\" style=\\\"width: 200px; margin-right: 20px;\\\">\\r\\n            <label><input type=\\\"checkbox\\\" name=\\\"form_data[calendar_year]\\\"> Calendar Year<\\/label>\\r\\n            <label style=\\\"margin-left: 10px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[rolling]\\\"> Rolling<\\/label>\\r\\n            <label style=\\\"margin-left: 10px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[plan_year_checkbox]\\\"> Plan Year:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[plan_year]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Visit Limits -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Visit Limit:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[visit_limit]\\\" style=\\\"width: 100px; margin-right: 20px;\\\">\\r\\n            <label><input type=\\\"checkbox\\\" name=\\\"form_data[combined]\\\"> Combined<\\/label>\\r\\n            <label style=\\\"margin-left: 10px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[per_discipline]\\\"> Per Discipline (PT\\/OT\\/SP)<\\/label>\\r\\n            <label style=\\\"margin-left: 10px;\\\">Modality Limit \\/Day:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[modality_limit]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Remaining Visits -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Remaining Visits: Combined<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[remaining_combined]\\\" style=\\\"margin-right: 10px;\\\">\\r\\n            <label>Per Discipline PT:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[remaining_pt]\\\" style=\\\"width: 80px; margin-right: 10px;\\\">\\r\\n            <label>OT:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[remaining_ot]\\\" style=\\\"width: 80px; margin-right: 10px;\\\">\\r\\n            <label>SP:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[remaining_sp]\\\" style=\\\"width: 80px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Co-pay Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Co-pay:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[copay]\\\" style=\\\"width: 100px; margin-right: 10px;\\\">\\r\\n            <label>Co-Insurance:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[coinsurance]\\\" style=\\\"width: 100px; margin-right: 20px;\\\">\\r\\n            <div style=\\\"display: flex; align-items: center;\\\">\\r\\n                <input type=\\\"checkbox\\\" name=\\\"form_data[patient_will_be_billed]\\\" style=\\\"margin-right: 5px;\\\">\\r\\n                <span class=\\\"highlight\\\" style=\\\"display: inline; padding: 0 2px; margin: 0;\\\">Patient will be billed (initials here)<\\/span>\\r\\n            <\\/div>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[patient_initials]\\\" style=\\\"margin-left: 5px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Deductible -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Deductible\\/Amount Used:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[deductible_amount]\\\" style=\\\"width: 100px; text-align: center;\\\">\\r\\n            <span style=\\\"margin: 0 5px;\\\">\\/<\\/span>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[deductible_used]\\\" style=\\\"width: 100px; text-align: center; margin-right: 20px;\\\">\\r\\n            \\r\\n            <label>OOP Max\\/Amount Used:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[oop_max]\\\" style=\\\"width: 100px; text-align: center;\\\">\\r\\n            <span style=\\\"margin: 0 5px;\\\">\\/<\\/span>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[oop_used]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Claim Info -->\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Claim Mailing Address:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[claim_address]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Electronic Payer ID:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[payer_id]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Timely Filing Period:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[filing_period]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Date Verified:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[date_verified]\\\" style=\\\"width: 150px;\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Spoke w\\/:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[spoke_with]\\\" style=\\\"width: 200px;\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Ref. #:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[ref_number]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Authorization Section -->\\r\\n        <div class=\\\"section-title\\\">\\r\\n            <h3 style=\\\"margin: 0; font-size: 16px; font-weight: bold;\\\">Authorization\\/Referral<\\/h3>\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <div style=\\\"flex: 1;\\\">\\r\\n                <label style=\\\"font-weight: bold; margin-right: 10px;\\\">Authorization Required:<\\/label>\\r\\n                <label><input type=\\\"checkbox\\\" name=\\\"form_data[auth_before_eval]\\\"> Before Evaluation<\\/label>\\r\\n                <label style=\\\"margin-left: 10px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[auth_after_eval]\\\"> After Evaluation<\\/label>\\r\\n            <\\/div>\\r\\n            <div style=\\\"flex: 1;\\\">\\r\\n                <label style=\\\"font-weight: bold; margin-right: 10px;\\\">Referral Required:<\\/label>\\r\\n                <label><input type=\\\"checkbox\\\" name=\\\"form_data[referral_yes]\\\"> Yes<\\/label>\\r\\n                <label style=\\\"margin-left: 10px;\\\"><input type=\\\"checkbox\\\" name=\\\"form_data[referral_no]\\\"> No<\\/label>\\r\\n            <\\/div>\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Submit Authorization to:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[submit_auth_to]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Phone:<\\/label>\\r\\n            <input type=\\\"tel\\\" name=\\\"form_data[auth_phone]\\\" style=\\\"width: 150px;\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Fax:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_fax]\\\" style=\\\"width: 150px;\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Notes:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_notes]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Authorization Number:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_number]\\\" style=\\\"margin-right: 20px;\\\">\\r\\n            <label>Units\\/Visits Approved:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[units_approved]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <div class=\\\"form-row\\\">\\r\\n            <label>Authorization Dates:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_dates]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Spoke w\\/:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_spoke_with]\\\">\\r\\n            <label style=\\\"margin-left: 10px;\\\">Ref. #:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[auth_ref]\\\">\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Disclaimer -->\\r\\n        <div class=\\\"highlight\\\">\\r\\n            The insurance information listed above has been explained to me and I fully understand what my insurance benefits may provide toward my treatment. I understand I am responsible for any payments that are deemed patient responsibility by my insurance plan.\\r\\n        <\\/div>\\r\\n\\r\\n        <!-- Signatures -->\\r\\n        <div class=\\\"signature-row\\\">\\r\\n            <label>Patient Signature:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[patient_signature]\\\">\\r\\n            \\r\\n            <label>Date:<\\/label>\\r\\n            <input type=\\\"date\\\" name=\\\"form_data[signature_date]\\\" style=\\\"width: 120px;\\\">\\r\\n            \\r\\n            <label>Verified By:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[verified_by]\\\" style=\\\"width: 80px;\\\">\\r\\n            \\r\\n            <label>PPT Rep:<\\/label>\\r\\n            <input type=\\\"text\\\" name=\\\"form_data[ppt_rep]\\\" style=\\\"width: 80px;\\\">\\r\\n        <\\/div>\\r\\n    <\\/div>\\r\\n<\\/body>\\r\\n<\\/html>\\r\\n\"}', '2025-11-22 08:57:00');

-- --------------------------------------------------------

--
-- Table structure for table `form_entries`
--

CREATE TABLE `form_entries` (
  `id` int(11) NOT NULL,
  `form_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `entry_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `form_entries`
--

INSERT INTO `form_entries` (`id`, `form_id`, `user_id`, `entry_data`, `created_at`, `updated_at`) VALUES
(139, 14, 15, '{\"print_after_save\":\"1\"}', '2025-11-22 09:03:36', '2025-11-22 09:03:36'),
(140, 14, 15, '{\"print_after_save\":\"0\"}', '2025-11-22 09:20:36', '2025-11-22 09:20:36'),
(141, 14, 15, '{\"print_after_save\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"dr\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"subscribers_name\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"id\":\"\",\"group\":\"\",\"effective\":\"\",\"plan_type\":\"\",\"plan_year\":\"\",\"visit_limit\":\"\",\"modality_limit_day\":\"\",\"remaining_visits_combined\":\"\",\"per_discipline_pt\":\"\",\"ot\":\"\",\"sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"deductibleamount_used\":\"\",\"oop_maxamount_used\":\"\",\"claim_mailing_address\":\"\",\"electronic_payer_id\":\"\",\"timely_filing_period\":\"\",\"date_verified\":\"\",\"spoke_w\":\"\",\"ref\":\"\",\"submit_authorization_to\":\"\",\"fax\":\"\",\"notes\":\"\",\"authorization_number\":\"\",\"unitsvisits_approved\":\"\",\"authorization_dates\":\"\",\"patient_signature\":\"\",\"date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:21:54', '2025-11-22 09:21:54'),
(142, 14, 15, '{\"print_after_save\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"dr\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"subscribers_name\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"id\":\"\",\"group\":\"\",\"effective\":\"\",\"plan_type\":\"\",\"plan_year\":\"\",\"visit_limit\":\"\",\"modality_limit_day\":\"\",\"remaining_visits_combined\":\"\",\"per_discipline_pt\":\"\",\"ot\":\"\",\"sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"deductibleamount_used\":\"\",\"oop_maxamount_used\":\"\",\"claim_mailing_address\":\"\",\"electronic_payer_id\":\"\",\"timely_filing_period\":\"\",\"date_verified\":\"\",\"spoke_w\":\"\",\"ref\":\"\",\"submit_authorization_to\":\"\",\"fax\":\"\",\"notes\":\"\",\"authorization_number\":\"\",\"unitsvisits_approved\":\"\",\"authorization_dates\":\"\",\"patient_signature\":\"\",\"date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:42:39', '2025-11-22 09:42:39'),
(143, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:50:58', '2025-11-22 09:50:58'),
(144, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:58:03', '2025-11-22 09:58:03'),
(145, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:58:18', '2025-11-22 09:58:18'),
(146, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 09:59:48', '2025-11-22 09:59:48'),
(147, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:11:14', '2025-11-22 12:11:14'),
(148, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:11:21', '2025-11-22 12:11:21'),
(149, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:13:14', '2025-11-22 12:13:14'),
(150, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:17:19', '2025-11-22 12:17:19'),
(151, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"2025-11-22\",\"rx_date\":\"2025-11-20\",\"doctor\":\"Hamza\",\"last_name\":\"Hamza\",\"first_name\":\"Hamza\",\"dob\":\"2025-11-22\",\"email\":\"Hamza@Hamza.com\",\"phone\":\"Hamza\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"Hamza\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:20:30', '2025-11-22 12:20:30'),
(152, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:21:15', '2025-11-22 12:21:15'),
(153, 14, 15, '{\"print_after_save\":\"1\",\"in_network\":\"1\",\"out_of_network\":\"1\",\"eval_date\":\"\",\"rx_date\":\"\",\"doctor\":\"\",\"last_name\":\"\",\"first_name\":\"\",\"dob\":\"\",\"email\":\"\",\"phone\":\"\",\"patient_is_subscriber\":\"1\",\"subscriber_name\":\"\",\"subscriber_dob\":\"\",\"relationship_to_patient\":\"\",\"primary_insurance\":\"\",\"insurance_phone\":\"\",\"insurance_id\":\"\",\"insurance_group\":\"\",\"effective_date\":\"\",\"plan_type\":\"\",\"calendar_year\":\"1\",\"rolling\":\"1\",\"plan_year_checkbox\":\"1\",\"plan_year\":\"\",\"visit_limit\":\"\",\"combined\":\"1\",\"per_discipline\":\"1\",\"modality_limit\":\"\",\"remaining_combined\":\"\",\"remaining_pt\":\"\",\"remaining_ot\":\"\",\"remaining_sp\":\"\",\"copay\":\"\",\"coinsurance\":\"\",\"patient_will_be_billed\":\"1\",\"patient_initials\":\"\",\"deductible_amount\":\"\",\"deductible_used\":\"\",\"oop_max\":\"\",\"oop_used\":\"\",\"claim_address\":\"\",\"payer_id\":\"\",\"filing_period\":\"\",\"date_verified\":\"\",\"spoke_with\":\"\",\"ref_number\":\"\",\"auth_before_eval\":\"1\",\"auth_after_eval\":\"1\",\"referral_yes\":\"1\",\"referral_no\":\"1\",\"submit_auth_to\":\"\",\"auth_phone\":\"\",\"auth_fax\":\"\",\"auth_notes\":\"\",\"auth_number\":\"\",\"units_approved\":\"\",\"auth_dates\":\"\",\"auth_spoke_with\":\"\",\"auth_ref\":\"\",\"patient_signature\":\"\",\"signature_date\":\"\",\"verified_by\":\"\",\"ppt_rep\":\"\"}', '2025-11-22 12:30:50', '2025-11-22 12:30:50');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `form_id` int(11) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `logo_text` varchar(500) DEFAULT NULL COMMENT 'Text to display with logo on forms',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `sync_token` varchar(100) DEFAULT NULL,
  `sheet_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `form_id`, `company_name`, `phone`, `address`, `logo_path`, `logo_text`, `created_at`, `sync_token`, `sheet_url`) VALUES
(8, 'admin', 'admin@admin.com', '$2y$10$K3MknvCFr076FoO8GFrQHuN9kY6Y3bjZ5R.PemtdiMo.oQGebznZ6', 'admin', NULL, 'PMEX eForms Suite', NULL, NULL, NULL, NULL, '2025-10-18 12:12:20', '56bc5b12575a4a13eb0d1cc8549451fb', NULL),
(15, 'user', 'user@user.com', '$2y$10$pJvaBWLsIWzOBBDuRyeTnO6oxxDLRxF7KsTC/hV1TJkGSf6To1Fg.', 'user', 14, 'Hamza', '', '', 'uploads/user_logos/user_logo_15_1763484674.png', 'Hamza Mughal', '2025-11-18 16:50:29', '5ef81b543c89925f3b79413f465b84961213ce0ce24288eb453aba797fb606f3', 'https://docs.google.com/spreadsheets/d/1Yt7txwUWKJdMTB572amqiW7TJzbgMAlT5c-BoJVjs7M/edit?gid=0#gid=0');

-- --------------------------------------------------------

--
-- Table structure for table `user_forms`
--

CREATE TABLE `user_forms` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `form_id` int(11) NOT NULL,
  `form_json` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_forms`
--

INSERT INTO `user_forms` (`id`, `user_id`, `form_id`, `form_json`, `created_at`, `updated_at`) VALUES
(1, 11, 2, '{\"body\":[{\"cols\":4,\"columns\":[[{\"type\":\"text\",\"label\":\"this is label\"}],[],[],[{\"type\":\"date\",\"label\":\"Date\"}]]}]}', '2025-10-19 13:39:09', '2025-10-19 13:45:59'),
(2, 9, 1, '{\"body\":[{\"cols\":4,\"columns\":[[{\"type\":\"text\",\"label\":\"this is label\"}],[],[{\"type\":\"email\",\"label\":\"Email\"}],[{\"type\":\"date\",\"label\":\"Date\"}]]}]}', '2025-10-19 13:44:03', '2025-10-19 13:45:28');

-- --------------------------------------------------------

--
-- Table structure for table `user_sheets`
--

CREATE TABLE `user_sheets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `form_id` int(11) NOT NULL,
  `sheet_url` varchar(500) NOT NULL,
  `view_url` varchar(255) DEFAULT NULL,
  `sheet_id` varchar(200) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `forms`
--
ALTER TABLE `forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `form_entries`
--
ALTER TABLE `form_entries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `form_id` (`form_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_forms`
--
ALTER TABLE `user_forms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_sheets`
--
ALTER TABLE `user_sheets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_form` (`user_id`,`form_id`),
  ADD KEY `form_id` (`form_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `forms`
--
ALTER TABLE `forms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `form_entries`
--
ALTER TABLE `form_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=154;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `user_forms`
--
ALTER TABLE `user_forms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_sheets`
--
ALTER TABLE `user_sheets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `user_sheets`
--
ALTER TABLE `user_sheets`
  ADD CONSTRAINT `user_sheets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_sheets_ibfk_2` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
