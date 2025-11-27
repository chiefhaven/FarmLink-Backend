-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Nov 27, 2025 at 09:04 AM
-- Server version: 11.3.2-MariaDB
-- PHP Version: 8.2.18

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `farmlink`
--

-- --------------------------------------------------------

--
-- Table structure for table `buyers`
--

DROP TABLE IF EXISTS `buyers`;
CREATE TABLE IF NOT EXISTS `buyers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `contact` varchar(191) DEFAULT NULL,
  `address` varchar(191) DEFAULT NULL,
  `preferred_crops` varchar(191) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `buyers_latitude_longitude_index` (`latitude`,`longitude`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(191) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel_cache_e2fb3504614f7ef633aeaced12430354:timer', 'i:1764013430;', 1764013430),
('laravel_cache_e2fb3504614f7ef633aeaced12430354', 'i:1;', 1764013430),
('laravel_cache_haven@havenmw.com|127.0.0.1:timer', 'i:1764013431;', 1764013431),
('laravel_cache_haven@havenmw.com|127.0.0.1', 'i:1;', 1764013431),
('laravel_cache_a6f155de15268698bea3ed1df3f9aab3:timer', 'i:1764231824;', 1764231824),
('laravel_cache_a6f155de15268698bea3ed1df3f9aab3', 'i:1;', 1764231824);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(191) NOT NULL,
  `owner` varchar(191) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
CREATE TABLE IF NOT EXISTS `comments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `expert_question_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_expert_question_id_foreign` (`expert_question_id`),
  KEY `comments_user_id_foreign` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expert_questions`
--

DROP TABLE IF EXISTS `expert_questions`;
CREATE TABLE IF NOT EXISTS `expert_questions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `question` text NOT NULL,
  `category` varchar(191) DEFAULT NULL,
  `answered_by` varchar(191) DEFAULT NULL,
  `answer` text DEFAULT NULL,
  `answered_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expert_questions_user_id_foreign` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expert_questions`
--

INSERT INTO `expert_questions` (`id`, `title`, `question`, `category`, `answered_by`, `answer`, `answered_at`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 'How to improve maize yield?', 'What are the best soil and fertilizer conditions to increase maize production?', 'Crop Management', 'Expert A', 'Use hybrid maize seeds, apply nitrogen-based fertilizer, and ensure proper irrigation.', '2025-11-23 13:13:43', NULL, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(2, 'Best practices for goat farming', 'What are the feeding and housing requirements for goats in Malawi?', 'Livestock', 'Expert B', 'Provide dry shelter, balanced diet, and regular deworming.', '2025-11-23 13:13:43', NULL, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(3, 'How to prevent rice diseases?', 'How can smallholder farmers reduce rice blast and bacterial blight?', 'Crop Management', 'Expert C', 'Use certified seed, rotate crops, and maintain field hygiene.', '2025-11-23 13:13:43', NULL, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(4, 'Organic fertilizer usage', 'How effective are organic fertilizers compared to chemical ones?', 'Sustainable Practices', 'Expert D', 'Organic fertilizers improve long-term soil health but work slower than chemicals.', '2025-11-23 13:13:43', NULL, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(5, 'Market pricing tips for tomatoes', 'How can farmers get better prices when selling tomatoes?', 'Agribusiness', 'Expert E', 'Sell in bulk, join cooperatives, and monitor market trends weekly.', '2025-11-23 13:13:43', NULL, '2025-11-23 13:13:43', '2025-11-23 13:13:43');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `farming_activities`
--

DROP TABLE IF EXISTS `farming_activities`;
CREATE TABLE IF NOT EXISTS `farming_activities` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `produce_id` bigint(20) UNSIGNED NOT NULL,
  `activity_date` date NOT NULL,
  `title` varchar(191) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `farming_activities_produce_id_foreign` (`produce_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `farming_activities`
--

INSERT INTO `farming_activities` (`id`, `produce_id`, `activity_date`, `title`, `description`, `created_at`, `updated_at`) VALUES
(1, 1, '2025-11-23', 'Land preparation', 'Prepare the land for planting maize.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(2, 1, '2025-11-30', 'Plant maize', 'Sow maize seeds in well-prepared soil.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(3, 1, '2025-12-07', 'Weeding', 'Remove weeds around maize plants to prevent competition.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(4, 1, '2025-12-14', 'Apply fertilizer', 'Use Urea or NPK fertilizer after 3 weeks of planting.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(5, 1, '2025-12-21', 'Harvest maize', 'Harvest mature maize cobs after drying.', '2025-11-23 13:13:43', '2025-11-23 13:13:43');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

DROP TABLE IF EXISTS `lessons`;
CREATE TABLE IF NOT EXISTS `lessons` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `topic_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(191) NOT NULL,
  `content` text DEFAULT NULL,
  `video_url` varchar(191) DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lessons_topic_id_foreign` (`topic_id`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `topic_id`, `title`, `content`, `video_url`, `order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Agricultural Context', 'Agriculture is the backbone of Malawi’s economy, contributing over 30% to GDP and employing nearly 80% of the population. Within this sector, maize stands as the most important staple crop, both nutritionally and economically. It is grown by the vast majority of smallholder farmers, who rely on it for household food security and income generation. Maize is deeply embedded in Malawian culture appearing in daily meals, national policies, and seasonal planning.\n\nDespite its prominence, maize farming in Malawi faces several challenges: low productivity, limited access to improved inputs, vulnerability to climate shocks, and market volatility. However, with the right interventions such as improved seed varieties, good agricultural practices (GAP), and better access to extension services maize farming holds immense potential to uplift rural livelihoods and contribute to national food sovereignty.', NULL, 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(2, 1, 'Seasonal Calendar', 'Malawi’s agricultural seasons are largely dictated by rainfall patterns. The main growing season begins with the onset of rains in November and continues through April, with harvesting typically occurring between May and July. This period is critical for rainfed maize cultivation, which dominates the landscape.\n\nIn areas with access to water source such as riverbanks, wetlands, or irrigation schemes farmers can engage in winter cropping from May to September. This second season allows for increased production and income diversification, especially when supported by treadle pumps, solar irrigation, or gravity-fed systems.\n\nClimate variability has made seasonal planning more complex. Delayed rains, dry spells, and floods are increasingly common, requiring farmers to adopt resilient practices such as early land preparation, drought-tolerant varieties, and conservation agriculture.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(3, 1, 'Land Tenure and Farm Structure', 'Most smallholder farmers in Malawi operate under customary land tenure systems, where land is inherited or allocated by traditional authorities. While this system provides access to land without formal purchase, it often lacks legal documentation, making it difficult for farmers to use land as collateral for loans or investment.\n\nFarm sizes are typically small averaging 0.5 to 2 hectares and are cultivated using manual labor and basic tools. Mechanization is rare, and access to tractors or ox-drawn implements is limited to better-resourced farmers or cooperatives. This constraint affects land preparation, planting efficiency, and overall productivity.\n\nAdditionally, gender dynamics play a role in land access and decision-making. Women contribute significantly to maize production but often face barriers in land ownership, input access, and extension services. Addressing these inequalities is essential for inclusive agricultural development.', NULL, 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(4, 1, 'Financing and Input Access', 'Formal financing for smallholder farmers remains a major bottleneck. Most rely on personal savings, informal lending groups, or seasonal credit from agro-dealers. Microfinance institutions and government programs like the Affordable Inputs Programme (AIP) offer some relief, but coverage and consistency vary.\n\nAccess to quality inputs such as certified seed, fertilizers, and crop protection products is improving but still uneven. Rural agro-dealer networks are growing, yet many farmers continue to use recycled seed or under-apply fertilizer due to cost constraints.\nStrengthening input supply chains and farmer education is key to unlocking higher yields and better returns.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(5, 3, 'Land preparation', 'Proper land preparation sets the foundation for healthy crop growth.\n\nTiming: Begin land preparation early ideally 4–6 weeks before the onset of rains\nto allow for soil aeration and weed decomposition.\n\nPlowing: Use hoes, ox-drawn plows, or tractors to break up soil. Deep plowing\n(15–20 cm) improves root penetration and water retention.\n\nRidging: Create contour ridges on sloped land to prevent erosion and conserve\nmoisture. Flat ridges are suitable for lowland areas.\n\nOrganic Matter: Incorporate compost, manure, or crop residues to enrich soil\nfertility and microbial activity.\n\nSoil Testing: Where possible, conduct basic soil tests to determine pH and\nnutrient levels. This guides fertilizer application.', NULL, 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(6, 3, 'Lesson 2: Best Practices in Land Preparation', 'In this lesson, we go deeper into land preparation with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(7, 4, 'Lesson 1: Overview of Soil Fertility and Manure Application', 'This lesson provides an introduction to soil fertility and manure application, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(8, 4, 'Lesson 2: Best Practices in Soil Fertility and Manure Application', 'In this lesson, we go deeper into soil fertility and manure application with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(9, 5, 'Lesson 1: Overview of Seed Selection and Varieties', 'This lesson provides an introduction to seed selection and varieties, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(10, 5, 'Lesson 2: Best Practices in Seed Selection and Varieties', 'In this lesson, we go deeper into seed selection and varieties with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(11, 6, 'Lesson 1: Overview of Planting and Germination', 'This lesson provides an introduction to planting and germination, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(12, 6, 'Lesson 2: Best Practices in Planting and Germination', 'In this lesson, we go deeper into planting and germination with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(13, 7, 'Lesson 1: Overview of Irrigation and Water Management', 'This lesson provides an introduction to irrigation and water management, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(14, 7, 'Lesson 2: Best Practices in Irrigation and Water Management', 'In this lesson, we go deeper into irrigation and water management with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(15, 8, 'Lesson 1: Overview of Weed and Nutrient Management', 'This lesson provides an introduction to weed and nutrient management, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(16, 8, 'Lesson 2: Best Practices in Weed and Nutrient Management', 'In this lesson, we go deeper into weed and nutrient management with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(17, 9, 'Lesson 1: Overview of Pest and Disease Control', 'This lesson provides an introduction to pest and disease control, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(18, 9, 'Lesson 2: Best Practices in Pest and Disease Control', 'In this lesson, we go deeper into pest and disease control with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(19, 10, 'Lesson 1: Overview of Harvesting and Post-Harvest Handling', 'This lesson provides an introduction to harvesting and post-harvest handling, highlighting key concepts, importance, and basic practices for successful maize production.', 'https://www.youtube.com/watch?v=8HkDBMbOh5w', 1, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(20, 10, 'Lesson 2: Best Practices in Harvesting and Post-Harvest Handling', 'In this lesson, we go deeper into harvesting and post-harvest handling with field demonstrations, real-world examples, and modern agricultural techniques tailored for maize farmers.', NULL, 2, '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(21, 11, 'Hybrid', 'Scientifically bred for high yield,\r\ndisease resistance, and uniformity.\r\nCannot be recycled.\r\n\r\nYield Potential\r\n6 - 10 tons/ha\r\n\r\nSustainability\r\nCommercial farming, highinput systems', NULL, 1, NULL, NULL),
(22, 11, 'OPV (Open Pollinated Variety)', 'Can be recycled once or twice without major yield loss. More affordable.\r\n\r\nYield potential\r\n3-5 tons/ha\r\n\r\nSustanability\r\nSmallholder farmers, mediuminput systems', NULL, 1, NULL, NULL),
(23, 11, 'Local/Traditional', 'Indigenous varieties passed down\r\nover generations. Low input, low\r\nyield, but culturally preferred.\r\n\r\nYield potential\r\n1-2tons/ha\r\n\r\nSustainability\r\nSubsistence farming, low-input systems', NULL, 1, NULL, NULL),
(24, 12, 'Hybrid varieties', 'MH30, MH41\r\nProduced by Seed Co Malawi, High yield, drought tolerance, early\r\nmaturity.\r\n\r\nSC403, SC627\r\nProduced by Seed Co Malawi\r\nStrong disease resistance, good cob size\r\n\r\nDK8031, DK9089\r\nProduced by Monsanto/Dekalb\r\nExcellent grain quality, fall armyworm\r\ntolerance.\r\n\r\nPAN53, PAN4M-19\r\nProduced by Pannar Seed\r\nMedium maturity, good standability.\r\n\r\nPEACOCK 10,PEACOCK 90 \r\nProduced by Peacock Seeds\r\nSuited for Southern Malawi, high shelling\r\n\r\nCAP9001, CAP9005\r\nProduced by Capstone Seeds Vigorous growth, adaptable to multiple zones', NULL, 1, NULL, NULL),
(25, 12, 'OPV varieties', 'These offer flexibility for farmers with limited resources and are often promoted in\r\ngovernment and NGO programs.\r\n\r\nZM523, ZM621\r\nCIMMYT/Seed Co\r\nDrought tolerant, good for recycling.\r\n\r\nChitedze 4, Chitedze 6\r\nProduced by Department of Agricultural Research Services (DARS), Locally bred, adaptable to low-input systems\r\n\r\nKanyani\r\nProduced by Peacock Seeds Affordable, moderate yield, early maturity.', NULL, 1, NULL, NULL),
(26, 12, 'Local/Traditional Varieties', 'These are often grown for household consumption and cultural reasons\r\n\r\nKaduya, Likuni, Kameme: \r\nKnown for taste and storability but low yield and poor pest resistance, Typically saved from previous harvests and planted without treatment.\r\n\r\nKey Traits to Consider When Selecting a Variety\r\n• Maturity Period: Early (90–100 days), Medium (110–120 days), Late (130+ days)\r\n• Drought Tolerance: Crucial for areas with erratic rainfall\r\n• Disease Resistance: Especially against maize streak virus, gray leaf spot, and downy mildew\r\n• Grain Type: Flint vs. dent; affects shelling, milling, and market preference\r\n• Storage Quality: Resistance to weevils and larger grain borer\r\n• Market Demand: Some buyers prefer specific varieties for flour, feed, or export', NULL, 1, NULL, NULL),
(27, 12, 'Where to Access Quality Seed', 'Farmers should purchase seed from certified agro-dealers or directly from seed\r\ncompanies. Avoid buying recycled seed from informal markets.\r\n\r\nMajor Seed Suppliers in Malawi:\r\n• Seed Co Malawi – Offers a wide range of hybrids and OPVs; strong presence in central and southern regions.\r\n• Monsanto/Dekalb – Known for high-performance hybrids like DK8031.\r\n• Pannar Seed – Offers regionally adapted hybrids with good agronomic support.\r\n• Peacock Seeds – Focuses on affordable, locally adapted varieties.\r\n• Capstone Seeds – Newer entrant with promising hybrid lines.\r\n• DARS (Government) – Breeds OPVs and distributes through extension\r\nprograms.', NULL, 1, NULL, NULL),
(28, 12, 'Seed Packaging and Labeling', '• Certified seed comes in labeled bags with:\r\n o Variety name\r\n o Lot number\r\n o Germination rate\r\n o Expiry date\r\n o Treatment status (e.g., fungicide-coated)\r\n• Recommended seed rate: 20–25 kg/ha for hybrids; 15–20 kg/ha for OPVs', NULL, 1, NULL, NULL),
(29, 9, 'Common Pests and Diseases in Maize Farming', 'Maize is vulnerable to a wide range of pests and diseases that can significantly reduce yield, grain quality, and market value. Understanding how to identify, prevent, and manage these threats is essential for sustainable production. Below is a comprehensive guide to the most prevalent pests and diseases affecting maize in Malawi, along with recommended control measures.\r\n\r\nPests\r\n1. Fall Armyworm (Spodoptera frugiperda)\r\n• Description: An invasive pest that feeds on maize leaves, whorls, and cobs.\r\nLarvae cause “windowpane” damage and bore into the growing point, leading to\r\nstunted plants and poor cob formation.\r\n• Symptoms:\r\no Ragged leaf edges\r\no Frass (insect droppings) in whorls\r\no Dead heart in young plants\r\n• Lifecycle: Eggs hatch in 2–3 days; larvae feed for 2–3 weeks before pupating in\r\nthe soil.\r\n• Control Measures:\r\no Chemical: Apply insecticides such as Steward, Belt, Proclaim Fit, or\r\nEmamectin benzoate early in infestation.\r\no Biological: Use Neem extracts, Bacillus thuringiensis (Bt), or encourage\r\nnatural predators like birds and parasitic wasps.\r\no Cultural: Early planting, crop rotation, and destruction of infested\r\nresidues.\r\no Monitoring: Use pheromone traps and weekly scouting to detect early\r\noutbreaks.\r\n2. Stem Borers (Busseola fusca, Chilo partellus)\r\n• Description: Larvae bore into maize stems, disrupting nutrient flow and\r\nweakening the plant.\r\n• Symptoms:\r\no Dead heart (central shoot dies)o Tunnels in stalks and ears\r\no Frass at entry holes\r\n• Lifecycle: Eggs laid on leaves; larvae migrate to stems and feed internally.\r\n• Control Measures:\r\no Chemical: Use Chlorpyrifos, Decis Forte, or Cypermethrin during early\r\nlarval stages.\r\no Cultural: Rotate with non-host crops (e.g., legumes), remove crop\r\nresidues, and avoid late planting.\r\no Resistant Varieties: Use hybrids with tolerance to stem borers.\r\n3. Storage Pests\r\n• Key Culprits:\r\no Larger Grain Borer (Prostephanus truncatus)\r\no Maize Weevil (Sitophilus zeamais)\r\n• Description: These pests attack stored maize, causing weight loss,\r\ncontamination, and reduced market value.\r\n• Symptoms:\r\no Holes in grains\r\no Powdery residues\r\no Foul odor in storage\r\n• Control Measures:\r\no Chemical: Treat grain with Actellic Super Dust, Shumba Super, or\r\nPirimiphos-methyl.\r\no Storage Techniques:\r\n▪ Use PICS bags (triple-layer hermetic storage)\r\n▪ Store in clean, dry, rodent-proof facilities\r\n▪ Dry maize to <13% moisture before storage\r\no Sanitation: Clean stores thoroughly and avoid mixing old and new grain.\r\nDiseases\r\n1. Gray Leaf Spot (Cercospora zeae-maydis)\r\n• Description: A fungal disease that causes rectangular lesions on leaves,\r\nreducing photosynthesis and weakening the plant.\r\n• Symptoms:\r\no Gray to tan lesions with defined margins\r\no Premature leaf senescence\r\no Poor cob development\r\n• Favorable Conditions: High humidity, dense planting, and poor air circulation.\r\n• Control Measures:\r\no Resistant Varieties: Use hybrids like MH30, SC403, or DK8031.\r\no Cultural: Practice crop rotation, avoid overhead irrigation, and remove\r\ninfected residues.\r\no Chemical: Apply fungicides such as Mancozeb, Tilt, or Score if disease\r\npressure is high.2. Maize Streak Virus (MSV)\r\n• Description: A viral disease transmitted by leafhoppers. It causes yellow streaks\r\non leaves and stunted growth.\r\n• Symptoms:\r\no Fine yellow lines running parallel to leaf veins\r\no Reduced plant vigor\r\no Poor cob formation\r\n• Control Measures:\r\no Seed Treatment: Use treated seed to reduce early infection.\r\no Early Planting: Avoid peak leafhopper populations.\r\no Resistant Varieties: Select varieties bred for MSV tolerance (e.g.,\r\nZM523, MH41).\r\no Vector Control: Use insecticides to manage leafhopper populations.\r\n3. Downy Mildew (Peronosclerospora spp.)\r\n• Description: A fungal-like disease that affects young maize plants, leading to\r\nsystemic infection and poor yields.\r\n• Symptoms:\r\no Pale yellow streaks on leaves\r\no White fungal growth on underside of leaves\r\no Stunted growth and malformed cobs\r\n• Favorable Conditions: Cool, moist environments and poorly drained soils.\r\n• Control Measures:\r\no Field Sanitation: Remove and destroy infected plants.\r\no Resistant Varieties: Use hybrids with genetic resistance.\r\no Crop Rotation: Avoid continuous maize cropping.\r\no Seed Treatment: Use fungicide-coated seed to prevent early infection.', NULL, 1, NULL, NULL),
(30, 9, 'Integrated Pest and Disease Management (IPDM)', 'Integrated Pest and Disease Management (IPDM) is a holistic approach that combines\r\nmultiple strategies to prevent, monitor, and control pests and diseases in a way that is economically viable, environmentally sound, and socially responsible. Instead of relying\r\nsolely on chemical pesticides, IPDM encourages farmers to use a mix of cultural, biological, mechanical, and chemical methods—guided by regular observation and informed decision-making.\r\n\r\n1. Preventive Measures\r\nPrevention is the first and most cost-effective line of defense. Healthy crops are less vulnerable to attack, and clean fields reduce the likelihood of pest and disease outbreaks.\r\n\r\n• Early Planting: Planting maize at the onset of rains helps crops establish before\r\npest populations peak. It also avoids late-season diseases like gray leaf spot and\r\nmaize streak virus.\r\n• Resistant Varieties: Use certified seeds bred for resistance to common threats\r\nsuch as fall armyworm, stem borers, and fungal diseases. Examples include\r\nMH30, SC403, DK8031, and ZM523.\r\n• Field Hygiene:\r\no Remove crop residues after harvest to eliminate pest breeding grounds.\r\no Practice crop rotation with legumes or root crops to break pest and\r\ndisease cycles.\r\no Avoid overcrowding plants to improve air circulation and reduce fungal\r\ninfections.\r\n• Soil Health: Incorporate organic matter and maintain balanced fertilization to\r\nstrengthen plant immunity.\r\n2. Monitoring and Early Detection\r\nRegular field monitoring allows farmers to detect problems early and respond before\r\ndamage becomes severe.\r\n• Scouting:\r\no Inspect fields at least once per week, especially during the first 6–8 weeks\r\nafter planting.\r\no Look for signs of pest damage (e.g., leaf holes, frass, dead hearts) and\r\ndisease symptoms (e.g., streaks, lesions, mildew).\r\n• Traps:\r\no Use pheromone traps to monitor fall armyworm populations.\r\no Sticky traps can help detect leafhoppers and other disease vectors.\r\n• Record Keeping:\r\no Maintain a field diary noting pest sightings, weather conditions, and control\r\nactions.\r\no Use this data to plan interventions and evaluate effectiveness.\r\n3. Biological Control\r\nBiological control uses living organisms or natural substances to suppress pests and\r\ndiseases without harming the environment.\r\n• Natural Enemies:\r\no Encourage beneficial insects such as ladybirds, lacewings, and parasitic\r\nwasps that prey on pests.\r\no Avoid broad-spectrum pesticides that kill both pests and beneficials.\r\n• Biopesticides:\r\no Use products derived from natural sources, such as Neem oil, Bacillus\r\nthuringiensis (Bt), or Beauveria bassiana.o These are safer for humans and pollinators and can be integrated with\r\nother control methods.\r\n• Habitat Management:\r\no Plant flowering borders or hedgerows to attract natural predators.\r\no Maintain biodiversity to support ecological balance.\r\n4. Chemical Control\r\nChemical pesticides are sometimes necessary, but they must be used responsibly to\r\navoid resistance, health risks, and environmental harm.\r\n• Judicious Use:\r\no Apply only when pest thresholds are exceeded—not as a routine.\r\no Follow label instructions for dosage, timing, and safety.\r\n• Rotation of Active Ingredients:\r\no Alternate between pesticide classes (e.g., pyrethroids, organophosphates,\r\ncarbamates) to prevent resistance buildup.\r\no Avoid repeated use of the same product season after season.\r\n• Targeted Application:\r\no Spot-spray affected areas rather than blanket spraying the entire field.\r\no Use calibrated sprayers to ensure even coverage and minimize waste.\r\n• Safety Precautions:\r\no Wear protective gear: gloves, masks, boots, and long sleeves.\r\no Store chemicals in locked, ventilated areas away from food and children.\r\no Dispose of empty containers safely—never reuse them.\r\n5. Farmer Training and Capacity Building\r\nEmpowering farmers with knowledge and skills is essential for successful IPDM\r\nimplementation.\r\n• Safe Pesticide Use:\r\no Train farmers on proper mixing, application, and storage of agrochemicals.\r\no Emphasize the importance of personal protective equipment (PPE).\r\n• Environmental Awareness:\r\no Teach the risks of pesticide runoff, groundwater contamination, and harm\r\nto pollinators.\r\no Promote eco-friendly alternatives and responsible disposal practices.\r\n• Community-Based Learning:\r\no Establish farmer field schools and demonstration plots.\r\no Encourage peer-to-peer learning and collective pest monitoring.\r\n• Extension Support:\r\no Link farmers with agricultural advisors, agro-dealers, and mobile platforms for timely information.\r\nWhy IPDM Matters• Reduces overreliance on chemicals\r\n• Protects human health and biodiversity\r\n• Enhances long-term productivity and soil health\r\n• Builds farmer resilience to climate and market shocks\r\n• Aligns with sustainable agriculture and donor compliance standards', NULL, 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_08_14_170933_add_two_factor_columns_to_users_table', 1),
(5, '2025_10_19_133917_create_topics_table', 1),
(6, '2025_10_19_134652_create_personal_access_tokens_table', 1),
(7, '2025_10_19_134735_create_lessons_table', 1),
(8, '2025_10_24_005608_create_produce_prices_migration_table', 1),
(9, '2025_10_24_010800_create_produces_table', 1),
(10, '2025_10_24_013048_create_buyers_table', 1),
(11, '2025_10_24_120042_create_farming_activities_table', 1),
(12, '2025_10_24_123351_create_comments_table', 1),
(13, '2025_10_24_130020_expert_questions', 1),
(14, '2025_10_24_190521_expert_questions', 1),
(15, '2025_10_28_013454_create_settings_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(191) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(191) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `produce`
--

DROP TABLE IF EXISTS `produce`;
CREATE TABLE IF NOT EXISTS `produce` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `unit` varchar(191) NOT NULL DEFAULT 'kg',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `produce_name_unique` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produce`
--

INSERT INTO `produce` (`id`, `name`, `unit`, `created_at`, `updated_at`) VALUES
(1, 'Maize', 'kg', '2025-11-23 13:13:43', '2025-11-23 13:13:43');

-- --------------------------------------------------------

--
-- Table structure for table `produce_prices`
--

DROP TABLE IF EXISTS `produce_prices`;
CREATE TABLE IF NOT EXISTS `produce_prices` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `produce_id` bigint(20) UNSIGNED NOT NULL,
  `market` varchar(191) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `price_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produce_prices_produce_id_foreign` (`produce_id`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produce_prices`
--

INSERT INTO `produce_prices` (`id`, `produce_id`, `market`, `price`, `price_date`, `created_at`, `updated_at`) VALUES
(1, 1, 'Lilongwe Central Market', 191.00, '2025-05-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(2, 1, 'Blantyre Market', 202.00, '2025-05-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(3, 1, 'Mzuzu Market', 184.00, '2025-05-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(4, 1, 'Kasungu Market', 186.00, '2025-05-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(5, 1, 'Zomba Market', 181.00, '2025-05-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(6, 1, 'Lilongwe Central Market', 207.00, '2025-06-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(7, 1, 'Blantyre Market', 196.00, '2025-06-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(8, 1, 'Mzuzu Market', 211.00, '2025-06-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(9, 1, 'Kasungu Market', 189.00, '2025-06-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(10, 1, 'Zomba Market', 209.00, '2025-06-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(11, 1, 'Lilongwe Central Market', 213.00, '2025-07-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(12, 1, 'Blantyre Market', 211.00, '2025-07-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(13, 1, 'Mzuzu Market', 218.00, '2025-07-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(14, 1, 'Kasungu Market', 204.00, '2025-07-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(15, 1, 'Zomba Market', 210.00, '2025-07-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(16, 1, 'Lilongwe Central Market', 209.00, '2025-08-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(17, 1, 'Blantyre Market', 221.00, '2025-08-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(18, 1, 'Mzuzu Market', 208.00, '2025-08-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(19, 1, 'Kasungu Market', 215.00, '2025-08-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(20, 1, 'Zomba Market', 210.00, '2025-08-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(21, 1, 'Lilongwe Central Market', 213.00, '2025-09-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(22, 1, 'Blantyre Market', 221.00, '2025-09-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(23, 1, 'Mzuzu Market', 210.00, '2025-09-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(24, 1, 'Kasungu Market', 214.00, '2025-09-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(25, 1, 'Zomba Market', 213.00, '2025-09-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(26, 1, 'Lilongwe Central Market', 230.00, '2025-10-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(27, 1, 'Blantyre Market', 226.00, '2025-10-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(28, 1, 'Mzuzu Market', 215.00, '2025-10-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(29, 1, 'Kasungu Market', 221.00, '2025-10-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(30, 1, 'Zomba Market', 218.00, '2025-10-01', '2025-11-23 13:13:43', '2025-11-23 13:13:43');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(191) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('76yffPQ0nZbxAzA7lzYJiyWybqFqGL1ostbtUVn5', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiU0lzWldTa1dZZHNHc1BoNG11anp1WUVNWVVoak5lTW55QXdXZGtWUSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyODoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3RvcGljcyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjI4OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvdG9waWNzIjtzOjU6InJvdXRlIjtzOjY6InRvcGljcyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1763919732),
('aYFo2S2uXzdx3DIlxxvLp9kIlSWUxPHn8CJRdSEq', NULL, NULL, '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTVRoWGNsaUpseVE0M3N3a2VOaUUzREVzOU9ZY010ajlRcjk5RXByOCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6ODoiaHR0cDovLzoiO3M6NToicm91dGUiO3M6NDoiaG9tZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1763904060),
('pCeEqorV2WWkrHJrp3mto8ELUyGd7ssnNXSmN9vK', NULL, NULL, '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTXNDbkF3bDcwZmVlclhYcE9HYmZqUWNsY3dhSm4wdGhyNXVSNHpIYiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6ODoiaHR0cDovLzoiO3M6NToicm91dGUiO3M6NDoiaG9tZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1763904066),
('PQcvp2IslIsBO1KBrxrpUOPgUtW5Fp8dS0vzDQxx', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiWUV4cDBtV3V5dDBUNWE0SmtvTzFpYmw5ZTYzZ0RwMTRnZHR1UklUTyI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyODoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3RvcGljcyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjI3OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1763982498),
('RMCgHv0FM87cl32U6Dq4rYDiHBV2JOKGqWdyQ1mr', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiU2t2YzlHaVNHRVBWQ0FVck12a3Jka2lrbUVobkphRUkzcUc3QnllbCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjg6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC90b3BpY3MiO3M6NToicm91dGUiO3M6NjoidG9waWNzIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1764013755),
('IdOCXCzyEH3yU7qw8cqOBEPONV9QKw372GJThSzp', NULL, NULL, '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiam9taHhzS3VKR2Z2TTJ1YVJxcW5UMEV2cEtIZE9lNzR4YU92ajlGeSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6ODoiaHR0cDovLzoiO3M6NToicm91dGUiO3M6NDoiaG9tZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1764013735),
('gEkNrzmiPLeKoQhfGTqOEOrNMJn4hCJGkxGVzUuV', NULL, NULL, '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiemxlNHJsdTg4OUxHUHBOUHFSUmhicHF6VjZ2aTR4ZjJZaXB2Qjl4RiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6ODoiaHR0cDovLzoiO3M6NToicm91dGUiO3M6NDoiaG9tZSI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=', 1764013755),
('cr4OIuFMk4RbcTTQivaBSVIoZjRyoIAckCNAp2ky', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoidHY2MVhiRE9QRW93Z1JTWVJtd0xEdkx3Q0JyRWZZUndWamZub2RsMiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyODoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3RvcGljcyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjI3OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19', 1764053712),
('vOr9073mNMgF6l9CeTNCIJ2tvTVpX7k2e5w885mL', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoiOEFYemdhWk90ZUVxTVpET3FDajhvZUhXeXdwMkFtQWJuR0RraldWayI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1764232134);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `app_version` varchar(191) NOT NULL DEFAULT '1.0.0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `topics`
--

DROP TABLE IF EXISTS `topics`;
CREATE TABLE IF NOT EXISTS `topics` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(191) NOT NULL,
  `image_url` varchar(191) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `topics`
--

INSERT INTO `topics` (`id`, `title`, `image_url`, `body`, `created_at`, `updated_at`) VALUES
(1, 'Introduction to Maize Farming', NULL, 'Maize is the most widely grown cereal crop in Malawi and a key contributor to food security and household income. This introduction covers the economic importance and role of maize in rural livelihoods.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(3, 'Land Preparation', NULL, 'Proper land preparation sets the foundation for healthy crop growth.\n\nTiming: Begin land preparation early ideally 4–6 weeks before the onset of rains\nto allow for soil aeration and weed decomposition.\n\nPlowing: Use hoes, ox-drawn plows, or tractors to break up soil. Deep plowing\n(15–20 cm) improves root penetration and water retention.\n\nRidging: Create contour ridges on sloped land to prevent erosion and conserve\nmoisture. Flat ridges are suitable for lowland areas.\n\nOrganic Matter: Incorporate compost, manure, or crop residues to enrich soil\nfertility and microbial activity.\n\nSoil Testing: Where possible, conduct basic soil tests to determine pH and\nnutrient levels. This guides fertilizer application.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(4, 'Soil Fertility and Manure Application', NULL, 'Balanced fertilization supports vigorous growth and high yields.\n• Basal Application:\n	o Apply compound fertilizer (e.g., 23:10:5+6S+1Zn) at planting.\n	o Rate: 200–250 kg/ha (4–5 bags)\n	o Method: Place fertilizer 5 cm away from seed to avoid burning.\n\n• Top Dressing:\n	o Apply UREA (46% N) 3–4 weeks after emergence.\n	o Rate: 200 kg/ha (4 bags)\n	o Split application improves nitrogen uptake.\n\n• Organic Supplements: Use compost or manure to supplement chemical fertilizers and improve soil structure.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(5, 'Seed Selection and Varieties', NULL, 'Choosing the right seed is critical to achieving high yields and disease resistance.\n\nCertified Seeds: Always use certified seeds from reputable suppliers (e.g., Seed Co, Pannar, Peacock). These are tested for purity, germination rate, and resistance.\n\nAgroecological Suitability: Select varieties suited to your region’s rainfall, altitude, and soil type. For example:\no MH30, SC403: High-yield hybrids for central and southern Malawi\no ZM523, ZM621: OPVs for low-input systems• Seed Storage: Store seeds in cool, dry conditions before planting. Avoid moisture and pests.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(6, 'Planting and Germination', NULL, 'Correct planting techniques ensure uniform crop establishment and optimal use of resources.\n• Timing: Plant within 2 weeks of the first effective rains to maximize moisture and minimize pest pressure.\n\n• Spacing:\no Rows: 75 cm apart\no Plants: 25 cm apart within rows\no Population: ~53,000 plants per hectare\n\n• Depth: Sow seeds at 3–5 cm depth to ensure good emergence.\n• Planting Method: Use dibble sticks or planting lines for accuracy. Avoid broadcasting.\n• Seed Rate: 20–25 kg/ha for hybrids; 15–20 kg/ha for OPVs.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(7, 'Irrigation and Water Management', NULL, 'Includes rain-fed maize production, conservation moisture practices, and supplemental irrigation strategies to reduce drought stress.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(8, 'Weed Management', NULL, 'Weeds compete with maize for nutrients, water, and light.\n• Manual Weeding: Conduct first weeding at 2–3 weeks after emergence, and second at 6 weeks.\n• Herbicides:\n	o Pre-emergence: Atrazine, Dual Gold\n	o Post-emergence: 2,4-D, Glyphosate (only for non-maize crops or conservation tillage)\n\n• Integrated Weed Management:\n	o Combine manual, chemical, and cultural methods.\n	o Practice crop rotation and cover cropping to suppress weeds naturally', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(9, 'Pest and Disease Control', NULL, 'Protecting maize from pests and diseases is essential for quality and yield.\n\nPests:\n• Fall Armyworm (Spodoptera frugiperda):\n	o Symptoms: Leaf holes, frass, stunted growth\n	o Control: Steward, Belt, Proclaim Fit; early planting; pheromone traps\n\n• Stem Borers:\n	o Symptoms: Dead heart, tunneling in stalks\n	o Control: Chlorpyrifos, Decis Forte; crop rotation\n\n• Storage Pests:\n	o Larger Grain Borer, weevils\n	o Control: Actellic Super Dust, Shumba Super; airtight bags\n\nDiseases:\n• Gray Leaf Spot:\n	o Symptoms: Rectangular lesions on leaves\n	o Control: Resistant varieties, crop rotation, fungicides\n\n• Maize Streak Virus:\n	o Symptoms: Yellow streaks, stunted plants\n	o Control: Early planting, seed treatment\n\n• Downy Mildew:\n	o Symptoms: White fungal growth, poor cob formation\n	o Control: Field sanitation, resistant varieties\n• Scouting: Inspect fields weekly for signs of pests or disease. Early detection is key.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(10, 'Harvesting and Post-Harvest Handling', NULL, 'Proper harvesting and storage preserve grain quality and reduce post-harvest losses.\n• Harvest Timing: Harvest when cobs are fully mature and husks are dry—usually 90–120 days after planting.\n• Drying:\n	o Dry cobs on raised platforms or tarpaulins.\n	o Target moisture content: 12–13% for safe storage.\n• Shelling: Use manual or mechanical shellers. Avoid mixing infested and clean grain.\n• Storage:\n	o Use clean, dry, rodent-proof facilities.\n	o Store in PICS bags or metal silos.o Apply storage protectants if needed.\n• Record Keeping: Track harvest volumes, losses, and sales to inform future planning.', '2025-11-23 13:13:43', '2025-11-23 13:13:43'),
(11, 'Maize Varieties and Seed Types in Malawi', NULL, 'Choosing the right maize variety is one of the most critical decisions a farmer can make. It influences yield, disease resistance, drought tolerance, input requirements, and market value. Malawi’s seed market offers a range of options—from high-yield hybrids to resilient open-pollinated varieties (OPVs) and traditional landraces. Below is a comprehensive guide to help farmers select the most suitable type for their agroecological zone, production goals, and resource levels.', NULL, NULL),
(12, 'Popular Maize Varieties in Malawi', NULL, 'Hybrid Varieties\nThese are ideal for farmers aiming for high productivity and market competitiveness.', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) NOT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Test User', 'test@example.com', '2025-11-23 13:13:43', '$2y$12$kgPMQNrWQaFqmjBn00AvJOE6blkYW0oG2y7smQ8KXUJu4Vpz/N5py', 'n8PZs1jLKs', 'oRqd1snrRm', '2025-11-23 13:13:43', '92MkNVUj0X', '2025-11-23 13:13:43', '2025-11-23 13:13:43');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
