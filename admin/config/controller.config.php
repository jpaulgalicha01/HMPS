<?php


class controller extends db
{

    /// Inserting Process


    protected function save_polygon($coordinates)
    {
        try {
            $query = $this->PlsConnect()->prepare("INSERT INTO area_polygon (coordinates) VALUES (:polygon_coordinates)");
            $query->bindParam(":polygon_coordinates", $coordinates);
            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Polygon saved successfully.',
                ];
            } else {
                return [
                    'message' => 'Failed to save polygon.',
                ];
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function insert_category($CategoryName, $CategoryLevelList)
    {
        $pdo = $this->PlsConnect();
        try {
            // Decode once here
            $CategoryLevelList = json_decode($CategoryLevelList, true);
            if (!is_array($CategoryLevelList)) {
                return ['message' => 'Invalid CategoryLevelList JSON'];
            }
            // Check if category exists
            $checking_query = $pdo->prepare(
                "SELECT 1 FROM category_name WHERE category_name = :category_name LIMIT 1"
            );
            $checking_query->bindParam(":category_name", $CategoryName);
            $checking_query->execute();
            if ($checking_query->fetch()) {
                return ['message' => 'Category Name is already used.'];
            }


            // Start transaction
            $pdo->beginTransaction();
            // Insert category
            $query = $pdo->prepare(
                "INSERT INTO category_name (category_name) VALUES (:category_name)"
            );
            $query->bindParam(":category_name", $CategoryName);
            $query->execute();
            $categoryId = $pdo->lastInsertId();
            // Insert levels
            $insertLevelQuery = $this->PlsConnect()->prepare(
                "INSERT INTO category_list_level (category_id, category_level_name, category_level_color) 
             VALUES (:category_id, :level_name, :level_color)"
            );

            foreach ($CategoryLevelList as $level) {
                $insertLevelQuery->bindParam(":category_id", $categoryId);
                $insertLevelQuery->bindParam(":level_name", $level['LevelName']);
                $insertLevelQuery->bindParam(":level_color", $level['Color']);
                $insertLevelQuery->execute();
            }
            // Commit transaction
            $pdo->commit();
            return [
                'status' => 200,
                'message' => 'Category added successfully.'
            ];
        } catch (PDOException $error) {
            // Rollback only if transaction is active
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['status' => 500, 'message' => $error->getMessage()];
        } finally {
            // Dispose/close connection if your wrapper supports it
            if (method_exists($pdo, 'dispose')) {
                $pdo->dispose();
            }
        }
    }

    protected function insert_area_setup($polygon_id, $category_coords, $CategoryID, $CategoryLevel)
    {
        try {
            $query = $this->PlsConnect()->prepare("INSERT INTO category_area (polygon_id, category_coordinates, category_id, category_level_id) VALUES (:polygon_id, :category_coords, :category_name, :category_level)");
            $query->bindParam(":polygon_id", $polygon_id);
            $query->bindParam(":category_coords", $category_coords);
            $query->bindParam(":category_name", $CategoryID);
            $query->bindParam(":category_level", $CategoryLevel);
            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Area setup saved successfully.',
                ];
            } else {
                return [
                    'message' => 'Failed to save area setup.',
                ];
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function add_purok_sitio($PurokName)
    {
        $query = $this->PlsConnect()->prepare("SELECT 1 FROM purok_sitio_list WHERE purok_sitio_name = :purok_name LIMIT 1");
        $query->bindParam(":purok_name", $PurokName);
        if ($query->execute()) {
            if ($query->fetch()) {
                return ['message' => 'Purok/Sitio Name is already used.'];
            }
        }
        $insertQuery = $this->PlsConnect()->prepare("INSERT INTO purok_sitio_list (purok_sitio_name) VALUES (:purok_name)");
        $insertQuery->bindParam(":purok_name", $PurokName);
        if ($insertQuery->execute()) {
            return [
                'status' => 200,
                'message' => 'Purok/Sitio added successfully.',
            ];
        } else {
            return [
                'message' => 'Failed to add Purok/Sitio.',
            ];
        }
    }

    protected function add_personal_information(
        $PhilSysID,
        $LastName,
        $FirstName,
        $MiddleName,
        $Suffix,
        $Birdthdate,
        $BirthPlace,
        $Sex,
        $CivilStatus,
        $Religion,
        $ResidentialAddress,
        $Citizenship,
        $Profession,
        $ContactNo,
        $EmailAddress,
        $HighestAttainmentEducation,
        $HighestAttainmentEducationSpecific,
        $TypeOfDisability,
        $TypeOfDisabilityOthers
    ) {
        try {
            // 1) Check if personal information already exists by person_unique_id
            $checkByPersonId = $this->PlsConnect()->prepare(
                "SELECT 1 FROM individual_records_list WHERE person_unique_id = :person_unique_id LIMIT 1"
            );
            $checkByPersonId->bindParam(":person_unique_id", $PersonUniqueID);
            $checkByPersonId->execute();
            if ($checkByPersonId->fetch()) {
                return [
                    'message' => 'Personal information already exists for this person_unique_id.'
                ];
            }

            if (!empty($EmailAddress) || !$EmailAddress == "") {
                // 2) Check if email already exists
                $checkByEmail = $this->PlsConnect()->prepare(
                    "SELECT 1 FROM individual_records_list WHERE email_address = :email_address LIMIT 1"
                );
                $checkByEmail->bindParam(":email_address", $EmailAddress);
                $checkByEmail->execute();
                if ($checkByEmail->fetch()) {
                    return [
                        'message' => 'Email address is already registered.'
                    ];
                }
            }


            // 3) Insert data
            $insert = $this->PlsConnect()->prepare(
                "INSERT INTO individual_records_list (
                    person_unique_id,
                    phil_sys_id,
                    last_name,
                    first_name,
                    middle_name,
                    suffix,
                    birdthdate,
                    birth_place,
                    sex,
                    civil_status,
                    religion,
                    residential_address,
                    citizenship,
                    profession,
                    contact_no,
                    email_address,
                    highest_attainment_education,
                    highest_attainment_education_specific,
                    type_of_disability,
                    type_of_disability_others,
                    date_encoded
                ) VALUES (
                    UUID(),
                    :phil_sys_id,
                    :last_name,
                    :first_name,
                    :middle_name,
                    :suffix,
                    :birdthdate,
                    :birth_place,
                    :sex,
                    :civil_status,
                    :religion,
                    :residential_address,
                    :citizenship,
                    :profession,
                    :contact_no,
                    :email_address,
                    :highest_attainment_education,
                    :highest_attainment_education_specific,
                    :type_of_disability,
                    :type_of_disability_others,
                    NOW()
                )"
            );
            // $insert->bindParam(":person_unique_id", new uui());
            $insert->bindParam(":phil_sys_id", $PhilSysID);
            $insert->bindParam(":last_name", $LastName);
            $insert->bindParam(":first_name", $FirstName);
            $insert->bindParam(":middle_name", $MiddleName);
            $insert->bindParam(":suffix", $Suffix);
            $insert->bindParam(":birdthdate", $Birdthdate);
            $insert->bindParam(":birth_place", $BirthPlace);
            $insert->bindParam(":sex", $Sex);
            $insert->bindParam(":civil_status", $CivilStatus);
            $insert->bindParam(":religion", $Religion);
            $insert->bindParam(":residential_address", $ResidentialAddress);
            $insert->bindParam(":citizenship", $Citizenship);
            $insert->bindParam(":profession", $Profession);
            $insert->bindParam(":contact_no", $ContactNo);
            $insert->bindParam(":email_address", $EmailAddress);
            $insert->bindParam(":highest_attainment_education", $HighestAttainmentEducation);
            $insert->bindParam(":highest_attainment_education_specific", $HighestAttainmentEducationSpecific);
            $insert->bindParam(":type_of_disability", $TypeOfDisability);
            $insert->bindParam(":type_of_disability_others", $TypeOfDisabilityOthers);

            if ($insert->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Personal information saved successfully.'
                ];
            }

            return [
                'status' => 500,
                'message' => 'Failed to save personal information.'
            ];
        } catch (PDOException $error) {
            return [
                'status' => 500,
                'message' => $error->getMessage(),
            ];
        }
    }


    protected function add_household_member($HouseHoldCoord, $HouseHoldNumber, $HouseHoldPurokSitio, $HouseHoldMember)
    {

        $pdo = $this->PlsConnect();
        try {
            $HouseHoldMember = json_decode($HouseHoldMember, true);
            if (!is_array($HouseHoldMember)) {
                return ['message' => 'Invalid HouseHoldMember JSON'];
            }

            // Check if category exists
            $checking_query = $pdo->prepare(
                "SELECT 1 FROM household_list WHERE household_number = :household_number LIMIT 1"
            );
            $checking_query->bindParam(":household_number", $HouseHoldNumber);
            $checking_query->execute();
            if ($checking_query->fetch()) {
                return ['message' => 'Hosuehold Number is already used.'];
            }
            /// check if family member is already added in other household
            $checking_member_query = $pdo->prepare(
                "SELECT 1 FROM household_member_list WHERE person_unique_id = :person_unique_id LIMIT 1"
            );
            foreach ($HouseHoldMember as $HouseHoldMemberList) {
                $checking_member_query->bindParam(":person_unique_id", $HouseHoldMemberList['person_unique_id']);
                $checking_member_query->execute();
                if ($checking_member_query->fetch()) {
                    /// show who is the family member name that is already added in other household
                    $fetch_member_name = $pdo->prepare(
                        "SELECT CONCAT(first_name, ' ', middle_name, ' ', last_name) AS full_name FROM individual_records_list WHERE person_unique_id = :person_unique_id LIMIT 1"
                    );
                    $fetch_member_name->bindParam(":person_unique_id", $HouseHoldMemberList['person_unique_id']);
                    $fetch_member_name->execute();
                    $member_name = $fetch_member_name->fetchColumn();
                    return ['message' => "Family member '$member_name' is already added in other household."];
                }
            }



            $pdo->beginTransaction();
            $houshold_id = uniqid();
            $query = $pdo->prepare(
                "INSERT INTO household_list (`houshold_id`, `household_coord`, `household_number`, `purok_sitio_id`) VALUES (:houshold_id,:household_coord,:household_number,:purok_sitio_id)"
            );
            $query->bindParam(":houshold_id", $houshold_id);
            $query->bindParam(":household_coord", $HouseHoldCoord);
            $query->bindParam(":household_number", $HouseHoldNumber);
            $query->bindParam(":purok_sitio_id", $HouseHoldPurokSitio);
            $query->execute();
            // Insert levels
            $insertLevelQuery = $pdo->prepare(
                "INSERT INTO household_member_list (`household_number`, `person_unique_id`, `family_order`) 
             VALUES (:household_number, :person_unique_id, :family_order)"
            );

            foreach ($HouseHoldMember as $HouseHoldMemberList) {
                $insertLevelQuery->bindParam(":household_number", $houshold_id);
                $insertLevelQuery->bindParam(":person_unique_id", $HouseHoldMemberList['person_unique_id']);
                $insertLevelQuery->bindParam(":family_order", $HouseHoldMemberList['family_order']);
                $insertLevelQuery->execute();
            }

            $pdo->commit();
            return [
                'status' => 200,
                'message' => 'Household added successfully.'
            ];
        } catch (PDOException $error) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['status' => 500, 'message' => $error->getMessage()];
        } finally {
            // Dispose/close connection if your wrapper supports it
            if (method_exists($pdo, 'dispose')) {
                $pdo->dispose();
            }
        }
    }


    protected function upload_csv()
    {
        $csvMimes = array('text/x-comma-separated-values', 'text/comma-separated-values', 'application/octet-stream', 'application/vnd.ms-excel', 'application/x-csv', 'text/x-csv', 'text/csv', 'application/csv', 'application/excel', 'application/vnd.msexcel', 'text/plain');
        $errorImport = [];
        if (empty($_FILES['fileInput']['name']) || !in_array($_FILES['fileInput']['type'], $csvMimes)) {
            return ['status' => 500, 'message' => 'Please upload a valid CSV file.'];
        }
        if (is_uploaded_file($_FILES['fileInput']['tmp_name'])) {
            $csvFile = fopen($_FILES['fileInput']['tmp_name'], 'r');
            fgetcsv($csvFile);
            while (($line = fgetcsv($csvFile)) !== FALSE) {
                try {
                    $this->add_personal_information(
                        $line[0], // PhilSysID
                        $line[1], // LastName
                        $line[2], // FirstName
                        $line[3], // MiddleName
                        $line[4], // Suffix
                        $line[5], // Birdthdate
                        $line[6], // BirthPlace
                        $line[7], // Sex
                        $line[8], // CivilStatus
                        $line[9], // Religion
                        $line[10], // ResidentialAddress
                        $line[11], // Citizenship
                        $line[12], // Profession
                        $line[13], // ContactNo
                        $line[14], // EmailAddress
                        $line[15], // HighestAttainmentEducation
                        $line[16], // HighestAttainmentEducationSpecific
                        $line[17], // TypeOfDisability
                        $line[18]  // TypeOfDisabilityOthers
                    );
                } catch (Exception $e) {
                    $errorImport[] = [
                        'line' => $line,
                        'error' => $e->getMessage()
                    ];
                }
            }
            fclose($csvFile);
        }
        $message = empty($errorImport) ? 'CSV file uploaded successfully.' : 'CSV file uploaded with some errors.';
        $status = empty($errorImport) ? 200 : 409;
        return ['status' => $status, 'data' => $errorImport, 'message' => $message];
    }

    protected function insert_template_notif($TemplateName, $categoryID, $CategoryLevel, $TemplateMessage)
    {
        try {
            $checking = $this->PlsConnect()->prepare("SELECT 1 FROM notification_template WHERE TemplateName = :TemplateName AND categoryID = :categoryID AND CategoryLevel = :CategoryLevel AND TemplateMessage = :TemplateMessage LIMIT 1");
            $checking->bindParam(":TemplateName", $TemplateName);
            $checking->bindParam(":categoryID", $categoryID);
            $checking->bindParam(":CategoryLevel", $CategoryLevel);
            $checking->bindParam(":TemplateMessage", $TemplateMessage);
            $checking->execute();
            if ($checking->fetch()) {
                return [
                    'message' => 'Message template is already added.'
                ];
            }

            // 2) Check Template Name (only if changed)
            if (!empty($TemplateName)) {
                $checkingEmail = $this->PlsConnect()->prepare(
                    "SELECT 1 FROM notification_template WHERE TemplateName = :TemplateName AND template_id != :template_id LIMIT 1"
                );
                $checkingEmail->bindParam(':TemplateName', $TemplateName);
                $checkingEmail->bindParam(':template_id', $template_id);
                $checkingEmail->execute();

                if ($checkingEmail->fetch()) {
                    return [
                        'status' => 409,
                        'message' => 'Notification Template Name is already use',
                    ];
                }
            }

            if (!empty($TemplateName)) {
                $checkingEmail = $this->PlsConnect()->prepare(
                    "SELECT 1 FROM notification_template WHERE categoryID = :categoryID AND CategoryLevel = :CategoryLevel LIMIT 1"
                );
                $checkingEmail->bindParam(':categoryID', $categoryID);
                $checkingEmail->bindParam(':CategoryLevel', $CategoryLevel);
                $checkingEmail->execute();

                if ($checkingEmail->fetch()) {
                    return [
                        'status' => 409,
                        'message' => 'Notification Category already assign',
                    ];
                }
            }

            $insert = $this->PlsConnect()->prepare("INSERT INTO `notification_template`
                (TemplateName, categoryID, CategoryLevel, TemplateMessage) 
                    VALUES (:TemplateName,:categoryID,:CategoryLevel,:TemplateMessage)
            ");

            $insert->bindParam(":TemplateName", $TemplateName);
            $insert->bindParam(":categoryID", $categoryID);
            $insert->bindParam(":CategoryLevel", $CategoryLevel);
            $insert->bindParam(":TemplateMessage", $TemplateMessage);
            if (!$insert->execute())
                return [
                    'status' => 500,
                    'message' => 'Failed to save Message Template.'
                ];

            return [
                'status' => 200,
                'message' => 'Message Template saved successfully.'
            ];
        } catch (PDOException $error) {
            return [
                'status' => 500,
                'message' => $error->getMessage(),
            ];
        }
    }


    protected function sending_notification($Categories, $CategoriesLevelId)
    {
        $pdo = $this->PlsConnect();
        $Count_Success = 0;
        $Count_Failed = 0;

        try {
            $pdo->beginTransaction();

            $checking_Notif_Exist = $pdo->prepare(
                "SELECT 1 FROM notification_template WHERE categoryID = :categoryID LIMIT 1"
            );
            $checking_Notif_Exist->bindParam(":categoryID", $Categories);
            $checking_Notif_Exist->execute();

            if (!$checking_Notif_Exist->fetch()) {
                $pdo->rollBack();
                return ['message' => 'Category not found.'];
            }
            // if (empty($categoriesLevelId)) {
            //     return ['status' => 409, 'message' => 'Please Select First Category Level.'];
            // }

            // Build placeholders for IN clause
            // $placeholders = implode(',', array_fill(0, count($Categories), '?'));
            $query = "SELECT DISTINCT
                        nt.TemplateMessage,
                        CONCAT(
                            irl.first_name, ' ', 
                            irl.middle_name, ' ', 
                            irl.last_name, 
                            CASE 
                            WHEN irl.suffix IS NOT NULL AND irl.suffix <> '' THEN CONCAT(', ', irl.suffix) 
                            ELSE '' 
                            END
                        ) AS full_name,
                        irl.contact_no
                  FROM notification_template nt
                  INNER JOIN category_area ca 
                      ON nt.categoryID = ca.category_id  
                     AND nt.CategoryLevel = ca.category_level_id
                  INNER JOIN household_list hl 
                      ON ST_Within(hl.location, ca.boundary)
                  INNER JOIN household_member_list hml 
                      ON hl.houshold_id = hml.household_number
                  INNER JOIN individual_records_list irl 
                      ON hml.person_unique_id = irl.person_unique_id
                  WHERE nt.CategoryID = :categoryID AND irl.contact_no <> ''
                  ORDER BY nt.categoryID ASC";


            // $params = array_merge([$Categories], $CategoriesLevelId);
            $stmt1 = $pdo->prepare($query);
            $stmt1->bindParam(":categoryID", $Categories);
            $stmt1->execute();

            foreach ($stmt1 as $varlist) {
                try {
                    $message = "Good day MR/MS. " . $varlist["full_name"] . "\n\n" . $varlist["TemplateMessage"];
                    SendingSMS($varlist["contact_no"], $message);
                    $Count_Success++;
                } catch (Exception $err) {
                    $Count_Failed++;
                }
            }

            $fetchingCategoriesName = $pdo->prepare(
                "SELECT category_name FROM category_name WHERE category_id = ? LIMIT 1"
            );
            $fetchingCategoriesName->execute([$Categories]);
            $categoryName = $fetchingCategoriesName->fetchColumn();

            if ($categoryName) {
                $insert = $pdo->prepare(
                    "INSERT INTO messaging_info (categories, success_count, failed_count) 
                 VALUES (:categories, :success_count, :failed_count)"
                );
                $insert->bindParam(":categories", $categoryName);
                $insert->bindParam(":success_count", $Count_Success, PDO::PARAM_INT);
                $insert->bindParam(":failed_count", $Count_Failed, PDO::PARAM_INT);
                $insert->execute();
            }

            $pdo->commit();
            return [
                'status' => 200,
                'message' => 'Successfully '
            ];
        } catch (PDOException $err) {
            $pdo->rollBack();
            return [
                'status' => 500,
                'message' => $err->getMessage(),
            ];
        }
    }


    /// Inserting Process

    /// Fetching Process


    protected function login_user($Uname, $Password)
    {
        $pass = md5($Password);
        $stmt = $this->PlsConnect()->prepare("SELECT * FROM `accounts` WHERE `uname`=:uname AND `pass`=:pass ");
        $stmt->bindParam(":uname", $Uname);
        $stmt->bindParam(":pass", $pass);
        $stmt->execute();
        return $stmt;
    }


    protected function get_polygon()
    {
        try {
            $query = $this->PlsConnect()->prepare("SELECT * FROM area_polygon");
            $query->execute();
            $rows = $query->fetchAll();
            return $rows;
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function get_category_list()
    {
        try {
            $stmt = $this->PlsConnect()->prepare("
            SELECT 
                cat_name.category_id,
                cat_name.category_name,
                cat_list_level.category_level_id,
                cat_list_level.category_level_name,
                cat_list_level.category_level_color
            FROM category_name cat_name
            LEFT JOIN category_list_level cat_list_level 
                ON cat_name.category_id = cat_list_level.category_id
            ORDER BY cat_name.category_id, cat_list_level.category_level_id asc
        ");
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $categories = [];

            foreach ($rows as $row) {
                $catId = $row['category_id'];

                // Initialize category if not yet created
                if (!isset($categories[$catId])) {
                    $categories[$catId] = [
                        "CategoryID" => $row['category_id'],
                        "CategoryName" => $row['category_name'],
                        "CategoryListLevel" => []
                    ];
                }

                // Add level if exists
                if (!empty($row['category_level_name'])) {
                    $categories[$catId]["CategoryListLevel"][] = [
                        "CategoryLevelId" => $row["category_level_id"],
                        "CatLevelName" => $row['category_level_name'],
                        "Color" => $row['category_level_color']
                    ];
                }
            }
            // Return as indexed array
            return array_values($categories);
        } catch (PDOException $error) {
            return ['status' => 500, 'message' => $error->getMessage()];
        }
    }

    protected function get_category_details_with_id($CategoryID)
    {
        try {
            $stmt = $this->PlsConnect()->prepare("
            SELECT 
                cat_name.category_id,
                cat_name.category_name,
                cat_list_level.category_level_name,
                cat_list_level.category_level_color,
                cat_list_level.category_level_id
            FROM category_name cat_name
            LEFT JOIN category_list_level cat_list_level 
                ON cat_name.category_id = cat_list_level.category_id
            WHERE cat_name.category_id = :category_id
            order by cat_list_level.category_level_id asc
        ");
            $stmt->bindParam(":category_id", $CategoryID);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                return ['status' => 404, 'message' => 'Category not found.'];
            }

            $categoryDetails = [
                "CategoryID" => $rows[0]['category_id'],
                "CategoryName" => $rows[0]['category_name'],
                "CategoryListLevel" => []
            ];

            foreach ($rows as $row) {
                if (!empty($row['category_level_name'])) {
                    $categoryDetails["CategoryListLevel"][] = [
                        "CategoryLevelID" => $row['category_level_id'],
                        "CatLevelName" => $row['category_level_name'],
                        "Color" => $row['category_level_color']
                    ];
                }
            }

            return $categoryDetails;
        } catch (PDOException $error) {
            return ['status' => 500, 'message' => $error->getMessage()];
        }
    }

    protected function get_category_all()
    {
        $stmt = $this->PlsConnect()->prepare("
            SELECT * FROM category_name
        ");
        $stmt->execute();
        return $stmt;
    }
    protected function get_category_level_id($categoryID)
    {
        $stmt = $this->PlsConnect()->prepare("
            SELECT category_level_id,category_level_name,category_level_color FROM category_list_level WHERE category_id = :category_id
        ");
        $stmt->bindParam(":category_id", $categoryID);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }


    protected function get_area_setup_list($mainLayerId)
    {
        $stmt = $this->PlsConnect()->prepare("
            SELECT 
            category_area.category_area_id, category_area.category_id,category_name.category_name, category_list_level.category_level_id,category_list_level.category_level_name,category_list_level.category_level_color,category_area.category_coordinates
            FROM area_polygon
            inner JOIN category_area on area_polygon.polygon_id = category_area.polygon_id
            INNER JOIN category_name on category_area.category_id = category_name.category_id
            INNER JOIN category_list_level on category_area.category_level_id = category_list_level.category_level_id
            WHERE area_polygon.polygon_id = :main_layer_id
            GROUP BY
            category_area.category_area_id, category_area.category_id,category_name.category_name, category_list_level.category_level_id,category_list_level.category_level_name,category_list_level.category_level_color,category_area.category_coordinates    
        ");
        $stmt->bindParam(":main_layer_id", $mainLayerId);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $response = [
                'status' => 500,
                'message' => 'No area setup found for the given main layer ID.'
            ];
            return $response;
        }
        return $rows;
    }

    protected function get_all_purok_sitio_list()
    {
        try {
            $query = $this->PlsConnect()->prepare("SELECT purok_sitio_id, purok_sitio_name FROM purok_sitio_list");
            $query->execute();
            $rows = $query->fetchAll();
            return $rows;
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function get_all_personal_records($term,$fromHouseholdMember)
    {
        try {

            // modified this query not exist in household_member_list instead of individual_records_list to avoid duplicate records

            $query = $this->PlsConnect()->prepare("SELECT
                    person_unique_id,
                    CONCAT('REC-', YEAR(date_encoded), '-', LPAD(preson_id, 6, '0')) AS reference_number,
                    CONCAT(
                        first_name, ' ', 
                        middle_name, ' ', 
                        last_name, 
                        CASE 
                            WHEN suffix IS NOT NULL AND suffix <> '' THEN CONCAT(', ', suffix) 
                            ELSE '' 
                        END
                    ) AS full_name
                FROM individual_records_list 
                WHERE UPPER(
                    CONCAT(
                        first_name, ' ', 
                        middle_name, ' ', 
                        last_name, 
                        CASE 
                            WHEN suffix IS NOT NULL AND suffix <> '' THEN CONCAT(', ', suffix) 
                            ELSE '' 
                        END
                    )
                ) LIKE UPPER(:term)
                AND (
                    :fromHouseholdMember = 0 OR 
                    not exists (
                    SELECT 1 
                    FROM household_member_list 
                    WHERE household_member_list.person_unique_id = individual_records_list.person_unique_id
                )
                )
            ");
            // Add wildcards here in PHP
            $likeTerm = "%{$term}%";
            $query->bindParam(":term", $likeTerm, PDO::PARAM_STR);
            $query->bindParam(":fromHouseholdMember", $fromHouseholdMember, PDO::PARAM_BOOL);
            $query->execute();
            $rows = $query->fetchAll();
            $modified = array_map(function ($row) {
                $row['person_unique_id'] = $row['person_unique_id'];
                $row['reference_number'] = $row['reference_number'];
                $row['full_name'] = $row['full_name'];
                return $row;
            }, $rows);
            return $modified;
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function get_records_with_id($PersonUniqueID)
    {
        $query = $this->PlsConnect()->prepare("SELECT person_unique_id,
                    phil_sys_id,
                    last_name,
                    first_name,
                    middle_name,
                    suffix,
                    birdthdate,
                    birth_place,
                    sex,
                    civil_status,
                    religion,
                    residential_address,
                    citizenship,
                    profession,
                    contact_no,
                    email_address,
                    highest_attainment_education,
                    highest_attainment_education_specific,
                    type_of_disability,
                    type_of_disability_others
                    FROM individual_records_list
                    WHERE person_unique_id = :person_unique_id
                    ");
        $query->bindParam(":person_unique_id", $PersonUniqueID);
        $query->execute();
        $rows = $query->fetchAll();

        $modified = array_map(function ($row) {
            $row['person_unique_id'] = $row['person_unique_id'];
            $row['phil_sys_id'] = $row['phil_sys_id'];
            $row['last_name'] = $row['last_name'];
            $row['first_name'] = $row['first_name'];
            $row['middle_name'] = $row['middle_name'];
            $row['suffix'] = $row['suffix'];
            $row['birdthdate'] = $row['birdthdate'];
            $row['birth_place'] = $row['birth_place'];
            $row['sex'] = $row['sex'];
            $row['civil_status'] = $row['civil_status'];
            $row['religion'] = $row['religion'];
            $row['residential_address'] = $row['residential_address'];
            $row['citizenship'] = $row['citizenship'];
            $row['profession'] = $row['profession'];
            $row['contact_no'] = $row['contact_no'];
            $row['email_address'] = $row['email_address'];
            $row['highest_attainment_education'] = $row['highest_attainment_education'];
            $row['highest_attainment_education_specific'] = $row['highest_attainment_education_specific'];
            $row['type_of_disability'] = $row['type_of_disability'];
            $row['type_of_disability_others'] = $row['type_of_disability_others'];
            return $row;
        }, $rows);

        return [
            'status' => 200,
            'data' => $modified
        ];
    }

    protected function get_all_sitio_purok()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT purok_sitio_id,purok_sitio_name FROM purok_sitio_list");
        $stmt->execute();
        return $stmt;
    }

    protected function get_houshold_list()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT 
                    hl.houshold_id,
                    hl.household_number,
                    ps.purok_sitio_name, 
                    CONCAT(
                COALESCE(
                    (SELECT UPPER(
                        GROUP_CONCAT(
                            CONCAT(
                                ir.first_name, ' ', 
                                ir.middle_name, ' ', 
                                ir.last_name, 
                                CASE 
                                    WHEN ir.suffix IS NOT NULL AND ir.suffix <> '' 
                                    THEN CONCAT(', ', ir.suffix) 
                                    ELSE '' 
                                END
                            )
                            SEPARATOR ' AND '
                        )
                    )
                    FROM household_member_list hm
                    left JOIN individual_records_list ir 
                        ON hm.person_unique_id = ir.person_unique_id
                    WHERE hm.household_number = hl.houshold_id 
                        AND hm.family_order IN (1,2)
                ), 'No Head')
                , ' with ',
                (SELECT COUNT(*) 
                    FROM household_member_list hm2
                    WHERE hm2.household_number = hl.houshold_id 
                    AND hm2.family_order NOT IN (1,2)),
                ' member(s)'
                ) AS FamilyMember

                FROM household_list hl
                left JOIN purok_sitio_list ps 
                    ON hl.purok_sitio_id = ps.purok_sitio_id;
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $HousholdList = array_map(function ($row) {
            $row["houshold_id"] = $row["houshold_id"];
            $row["household_number"] = $row["household_number"];
            $row["purok_sitio_name"] = $row["purok_sitio_name"];
            $row["FamilyMember"] = $row["FamilyMember"];
            return $row;
        }, $rows);

        return $HousholdList;
    }

    protected function get_houshold_list_with_category($categoryId, $filterType, $keyword)
    {
        $whereClause = "WHERE 1 = 1";
        $joinClause = "";
        $params = [];

        if ($categoryId !== "All" && !empty($categoryId)) {
            $joinClause .= " inner JOIN category_area c on ST_Within( hl.location,c.boundary)
               inner JOIN category_list_level cll on c.category_level_id = cll.category_level_id
            ";
            $whereClause .= " AND c.category_id = :category_id";
            $params[":category_id"] = $categoryId;
        }else {
            $joinClause .= " LEFT JOIN category_list_level cll
                ON cll.category_level_id = (
                    SELECT ca.category_level_id
                    FROM category_area ca
                    WHERE ST_Within(hl.location, ca.boundary)
                    ORDER BY ca.category_level_id ASC
                    LIMIT 1
                )
               
            ";

        }
        if ($filterType !== null && $keyword !== '') {
            if ($filterType == '1') {
                $whereClause .= " AND hl.household_number LIKE :keyword";
                $params[":keyword"] = "%{$keyword}%";
            } else if ($filterType == '2') {
                $whereClause .= " AND CONCAT(ir.first_name,' ',ir.middle_name,' ',ir.last_name) LIKE :keyword";
                $params[":keyword"] = "%{$keyword}%";
            } else if ($filterType == '3') {
                $whereClause .= " AND hl.purok_sitio_id = :keyword";
                $params[":keyword"] = $keyword;
            }
        }
        $sql = "SELECT DISTINCT
                    hl.houshold_id,
                    hl.household_number,
                    CONCAT(
                        COALESCE(
                            (SELECT UPPER(
                                GROUP_CONCAT(
                                    CONCAT(
                                        ir.first_name, ' ', 
                                        ir.middle_name, ' ', 
                                        ir.last_name, 
                                        CASE 
                                            WHEN ir.suffix IS NOT NULL AND ir.suffix <> '' 
                                            THEN CONCAT(', ', ir.suffix) 
                                            ELSE '' 
                                        END
                                    )
                                    SEPARATOR ' AND '
                                )
                    )
                    FROM household_member_list hm
                    left JOIN individual_records_list ir 
                        ON hm.person_unique_id = ir.person_unique_id
                    WHERE hm.household_number = hl.houshold_id 
                        AND hm.family_order IN (1,2)), 'No Head')
                , ' with ',
                (SELECT COUNT(*) 
                    FROM household_member_list hm2
                    WHERE hm2.household_number = hl.houshold_id 
                    AND hm2.family_order NOT IN (1,2)),
                ' member(s)'
                ) AS FamilyMember,
                cll.category_level_color

                FROM household_list hl
                -- left JOIN category_area c on ST_Within( hl.location,c.boundary)
                -- inner  JOIN category_list_level cll on c.category_level_id = cll.category_level_id
                inner JOIN household_member_list hml on hl.houshold_id = hml.household_number
                inner JOIN individual_records_list ir on hml.person_unique_id = ir.person_unique_id
        ";
        $sql .= $joinClause;
        $sql .= $whereClause;

        $stmt = $this->PlsConnect()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    protected function load_markers($HouseHoldID)
    {
        if (empty($HouseHoldID) || $HouseHoldID == 0) {
            return null;
        }

        $stmt = $this->PlsConnect()->prepare("
        SELECT household_coord 
        FROM household_list 
        WHERE houshold_id = :houshold_id 
        LIMIT 1
    ");
        $stmt->bindParam(":houshold_id", $HouseHoldID);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    protected function fetch_houshold_info($HouseHoldID)
    {


        if (empty($HouseHoldID) || $HouseHoldID == 0) {
            return null;
        }

        $stmt = $this->PlsConnect()->prepare(" SELECT 
            household_list.houshold_id,
            household_list.household_coord,
            household_list.household_number,
            household_list.purok_sitio_id,
            individual_records_list.person_unique_id,
            CONCAT(
                        first_name, ' ', 
                        middle_name, ' ', 
                        last_name, 
                        CASE 
                            WHEN suffix IS NOT NULL AND suffix <> '' THEN CONCAT(', ', suffix) 
                            ELSE '' 
                        END
                    ) AS full_name,
            household_member_list.family_order,
            purok_sitio_list.purok_sitio_name
            FROM household_list 
            left join household_member_list on household_list.houshold_id = household_member_list.household_number
            left join individual_records_list on household_member_list.person_unique_id = individual_records_list.person_unique_id
            left join purok_sitio_list on household_list.purok_sitio_id = purok_sitio_list.purok_sitio_id

            where `houshold_id`= :houshold_id
        ");
        $stmt->bindParam(":houshold_id", $HouseHoldID);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['status' => 404, 'message' => 'Household Number not found.'];
        }

        $HouseHoldList = [
            "houshold_id" => $rows[0]['houshold_id'],
            "household_coord" => $rows[0]['household_coord'],
            "household_number" => $rows[0]['household_number'],
            "purok_sitio_id" => $rows[0]['purok_sitio_id'],
            "purok_sitio_name" => $rows[0]['purok_sitio_name'],
            "HouseHoldMemberList" => []
        ];

        foreach ($rows as $row) {
            if (!empty($row['person_unique_id'])) {
                $HouseHoldList["HouseHoldMemberList"][] = [
                    "person_unique_id" => $row['person_unique_id'],
                    "full_name" => $row["full_name"],
                    "family_order" => $row['family_order'],
                ];
            }
        }

        return $HouseHoldList;
    }

    protected function count_population()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT * FROM individual_records_list");
        $stmt->execute();
        return $stmt;
    }

    protected function count_household()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT * FROM household_list");
        $stmt->execute();
        return $stmt;
    }
    protected function fetching_household_coords()
    {

        $stmt = $this->PlsConnect()->prepare("SELECT `houshold_id`, `household_coord`, `household_number` FROM `household_list`");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }


    protected function fetching_house_hold_info($CategoryID, $CategoryLevelID)
    {
        $query = " SELECT 
            hl.houshold_id AS household_id,
            hl.household_number,
            CONCAT(
                COALESCE(
                    (SELECT UPPER(
                        GROUP_CONCAT(
                            CONCAT(
                                ir.first_name, ' ', 
                                ir.middle_name, ' ', 
                                ir.last_name, 
                                CASE 
                                WHEN ir.suffix IS NOT NULL AND ir.suffix <> '' 
                                THEN CONCAT(', ', ir.suffix) 
                                ELSE '' 
                                END
                            )
                            SEPARATOR ' AND '
                        )
                    )
                    FROM household_member_list hm
                    left JOIN individual_records_list ir 
                    ON hm.person_unique_id = ir.person_unique_id
                    WHERE hm.household_number = hl.houshold_id 
                    AND hm.family_order IN (1,2)
                    ), 'No Head')
                , ' with ',
                (SELECT COUNT(*) 
                FROM household_member_list hm2
                WHERE hm2.household_number = hl.houshold_id 
                AND hm2.family_order NOT IN (1,2)),
                ' member(s)'
            ) AS FamilyMember
            FROM household_list hl
            JOIN category_area c on ST_Within( hl.location,c.boundary)
            where c.category_id = :category_id AND c.category_level_id = :category_level_id
        ";
        $stmt = $this->PlsConnect()->prepare($query);
        $stmt->bindParam(":category_id", $CategoryID);
        $stmt->bindParam(":category_level_id", $CategoryLevelID);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return $rows;
    }



    protected function get_pwd_category()
    {
        try {
            $stmt = $this->PlsConnect()->prepare("
            WITH categories AS (
                SELECT 'N/A' AS type_of_disability UNION ALL
                SELECT 'Psychosocial Disability' UNION ALL
                SELECT 'Chronic Illness' UNION ALL
                SELECT 'Learning Disability' UNION ALL
                SELECT 'Visual Disability' UNION ALL
                SELECT 'Orthopedic / Physical Disability' UNION ALL
                SELECT 'Mental Disability / Intellectual Disability' UNION ALL
                SELECT 'Hearing Disability (Deaf / Hard of Hearing)' UNION ALL
                SELECT 'Speech and Language Impairment' UNION ALL
                SELECT 'Cancer and Rare Diseases' UNION ALL
                SELECT 'Others'
            )
            SELECT c.type_of_disability,
                  (SELECT COUNT(type_of_disability) from individual_records_list WHERE type_of_disability = c.type_of_disability ) AS total_count
            FROM categories c
     
        ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function get_age_cat()
    {
        try {
            $query = "WITH categories AS (
                        SELECT 0 AS min_age UNION ALL
                        SELECT 2 UNION ALL
                        SELECT 4 UNION ALL
                        SELECT 6 UNION ALL
                        SELECT 12 UNION ALL
                        SELECT 20 UNION ALL
                        SELECT 40 UNION ALL
                        SELECT 60 
                    ),
                    bracket_ranges AS (
                        SELECT 
                            min_age,
                            -- Dynamically gets the next bracket's age as the max limit
                            LEAD(min_age) OVER (ORDER BY min_age) AS max_age
                        FROM categories
                    )
                    SELECT 
                        b.min_age AS age_category,
                        COUNT(i.birdthdate) AS total_count
                    FROM bracket_ranges b
                    LEFT JOIN individual_records_list i 
                        -- Calculates age and ensures it falls strictly within the min and max limits
                        ON TIMESTAMPDIFF(YEAR, i.birdthdate, CURDATE()) >= b.min_age
                        AND (b.max_age IS NULL OR TIMESTAMPDIFF(YEAR, i.birdthdate, CURDATE()) < b.max_age)
                    GROUP BY b.min_age
                    ORDER BY b.min_age;
                    ";
            $sql = $this->PlsConnect()->prepare($query);
            $sql->execute();

            $rows = $sql->fetchAll();
            $HousholdList = array_map(function ($row) {
                if ($row["age_category"] == "0") {
                    $row["age_category"] = "Infants: 0–1 year";
                }
                if ($row["age_category"] == "2") {
                    $row["age_category"] = "Toddlers: 2–3 years";
                }
                if ($row["age_category"] == "4") {
                    $row["age_category"] = "Preschoolers: 4–5 years";
                }
                if ($row["age_category"] == "6") {
                    $row["age_category"] = "Middle Childhood: 6–11 years";
                }
                if ($row["age_category"] == "12") {
                    $row["age_category"] = "Adolescents / Teenagers: 12–19 years";
                }
                if ($row["age_category"] == "20") {
                    $row["age_category"] = "Young Adults: 20–39 years";
                }
                if ($row["age_category"] == "40") {
                    $row["age_category"] = "Middle-Aged Adults: 40–59 years";
                }
                if ($row["age_category"] == "60") {
                    $row["age_category"] = "Seniors / Older Adults: 60+ years";
                }
                $row["total_count"] =  $row["total_count"];
                return $row;
            }, $rows);

            return $HousholdList;
        } catch (PDOException $err) {
            return  $err->getMessage();
        }
    }

    protected function get_age_purok_report()
    {
        try {
            $query = "
                SELECT DISTINCT
                    CASE
                        WHEN residents.age_years < 2 THEN 0
                        WHEN residents.age_years < 4 THEN 2
                        WHEN residents.age_years < 6 THEN 4
                        WHEN residents.age_years < 12 THEN 6
                        WHEN residents.age_years < 20 THEN 12
                        WHEN residents.age_years < 40 THEN 20
                        WHEN residents.age_years < 60 THEN 40
                        ELSE 60
                    END AS category_id,
                    CASE
                        WHEN residents.age_years < 2 THEN 'Infants: 0-1 year'
                        WHEN residents.age_years < 4 THEN 'Toddlers: 2-3 years'
                        WHEN residents.age_years < 6 THEN 'Preschoolers: 4-5 years'
                        WHEN residents.age_years < 12 THEN 'Middle Childhood: 6-11 years'
                        WHEN residents.age_years < 20 THEN 'Adolescents / Teenagers: 12-19 years'
                        WHEN residents.age_years < 40 THEN 'Young Adults: 20-39 years'
                        WHEN residents.age_years < 60 THEN 'Middle-Aged Adults: 40-59 years'
                        ELSE 'Seniors / Older Adults: 60+ years'
                    END AS age_category,
                    residents.purok_sitio_id,
                    residents.purok_sitio_name,
                    residents.age_years,
                    residents.full_name,
                    residents.household_number,
                    residents.person_unique_id
                FROM (
                    SELECT
                        ir.person_unique_id,
                        ir.first_name,
                        ir.last_name,
                        TIMESTAMPDIFF(YEAR, ir.birdthdate, CURDATE()) AS age_years,
                        TRIM(CONCAT_WS(' ', ir.first_name, ir.middle_name, ir.last_name, NULLIF(ir.suffix, ''))) AS full_name,
                        hl.household_number AS household_number,
                        hl.purok_sitio_id,
                        COALESCE(ps.purok_sitio_name, 'Unassigned Purok') AS purok_sitio_name
                    FROM individual_records_list ir
                    LEFT JOIN household_member_list hm
                        ON hm.person_unique_id = ir.person_unique_id
                    LEFT JOIN household_list hl
                        ON hl.houshold_id = hm.household_number
                    LEFT JOIN purok_sitio_list ps
                        ON ps.purok_sitio_id = hl.purok_sitio_id
                ) AS residents
                WHERE residents.age_years >= 0
                ORDER BY category_id, purok_sitio_name, last_name, first_name
            ";

            $statement = $this->PlsConnect()->prepare($query);
            $statement->execute();
            return $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $error) {
            return [
                'status' => 500,
                'message' => 'Unable to load the age category report.'
            ];
        }
    }

    protected function get_all_template_message()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT
            notif_temp.template_id,
            CONCAT(UPPER(LEFT(notif_temp.TemplateName, 1)), LOWER(SUBSTRING(notif_temp.TemplateName, 2))) AS TemplateName,
            IF(
                CHAR_LENGTH(notif_temp.TemplateMessage) > 50, 
                CONCAT(UPPER(LEFT(notif_temp.TemplateMessage, 1)), LOWER(SUBSTRING(notif_temp.TemplateMessage, 2, 49)), '...'), 
                CONCAT(UPPER(LEFT(notif_temp.TemplateMessage, 1)), LOWER(SUBSTRING(notif_temp.TemplateMessage, 2)))
            ) AS TemplateMessage,
            CONCAT(UPPER(LEFT(cat_name.category_name, 1)), LOWER(SUBSTRING(cat_name.category_name, 2))) AS category_name,
            cat_level_list.category_level_name,
            cat_level_list.category_level_color,
            DATE_FORMAT(notif_temp.DateAdded, '%M %d, %Y %h:%i:%s %p') AS DateAdded
            FROM `notification_template` notif_temp
            inner join category_name cat_name on notif_temp.categoryID = cat_name.category_id
            inner join category_list_level cat_level_list on notif_temp.CategoryLevel = cat_level_list.category_level_id
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function get_temple_info($templateID)
    {
        $fetch = $this->PlsConnect()->prepare("SELECT `template_id`, `TemplateName`, `categoryID`, `CategoryLevel`, `TemplateMessage` FROM `notification_template`  WHERE template_id = :template_id");
        $fetch->bindParam(":template_id", $templateID);
        $fetch->execute();

        return [
            'status' => 200,
            'data' => $fetch->fetchAll(PDO::FETCH_ASSOC)
        ];
    }

    protected function get_all_sms_history()
    {
        $stmt = $this->PlsConnect()->prepare("SELECT `messaging_id`, `date`, `categories`, `success_count`, `failed_count` FROM `messaging_info`");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /// Fetching Process

    /// Deleting Process
    protected function delete_polygon($polygonId)
    {
        try {
            $query = $this->PlsConnect()->prepare("DELETE FROM area_polygon WHERE polygon_id = :polygon_id");
            $query->bindParam(":polygon_id", $polygonId);
            if ($query->execute()) {
                return 1;
            } else {
                return "Failed to delete polygon.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function delete_category($CategoryID)
    {
        try {
            $query = $this->PlsConnect()->prepare("DELETE FROM category_name WHERE category_id = :category_id");
            $query->bindParam(":category_id", $CategoryID);
            if ($query->execute()) {
                $deleteLevelsQuery = $this->PlsConnect()->prepare(
                    "DELETE FROM category_list_level WHERE category_id = :category_id"
                );
                $deleteLevelsQuery->bindParam(":category_id", $CategoryID);
                $deleteLevelsQuery->execute();
                return 1;
            } else {
                return "Failed to delete category.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function delete_area_setup($category_area_id)
    {
        try {
            $query = $this->PlsConnect()->prepare("DELETE FROM category_area WHERE category_area_id = :category_area_id");
            $query->bindParam(":category_area_id", $category_area_id);
            if ($query->execute()) {
                return 1;
            } else {
                return "Failed to delete area setup.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }
    protected function delete_purok_sitio($PurokUniqueId)
    {
        try {
            $checking_query = $this->PlsConnect()->prepare("SELECT 1 FROM purok_sitio_list WHERE purok_sitio_id = :purok_sitio_id LIMIT 1");
            $checking_query->bindParam(":purok_sitio_id", $PurokUniqueId);
            if ($checking_query->execute()) {
                if (!$checking_query->fetch()) {
                    return "Purok/Sitio not found.";
                }
            }

            $query = $this->PlsConnect()->prepare("DELETE FROM purok_sitio_list WHERE purok_sitio_id = :purok_sitio_id");
            $query->bindParam(":purok_sitio_id", $PurokUniqueId);
            if ($query->execute()) {
                return 1;
            } else {
                return "Failed to delete Purok/Sitio.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function delete_individual_personInfo($PersonUniqueID)
    {
        try {
            $checking_query = $this->PlsConnect()->prepare("SELECT 1 FROM individual_records_list WHERE person_unique_id = :person_unique_id LIMIT 1");
            $checking_query->bindParam(":person_unique_id", $PersonUniqueID);
            if ($checking_query->execute()) {
                if (!$checking_query->fetch()) {
                    return "No Data Found.";
                }
            }

            $query = $this->PlsConnect()->prepare("DELETE FROM individual_records_list WHERE person_unique_id = :person_unique_id");
            $query->bindParam(":person_unique_id", $PersonUniqueID);
            if ($query->execute()) {
                return 1;
            } else {
                return "Failed to delete information.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }


    protected function delete_household($HouseHoldID)
    {
        try {
            $query = $this->PlsConnect()->prepare("DELETE FROM household_list WHERE houshold_id = :houshold_id");
            $query->bindParam(":houshold_id", $HouseHoldID);
            if ($query->execute()) {
                $deleteLevelsQuery = $this->PlsConnect()->prepare(
                    "DELETE FROM household_member_list WHERE household_number = :household_number"
                );
                $deleteLevelsQuery->bindParam(":household_number", $HouseHoldID);
                $deleteLevelsQuery->execute();
                return 1;
            } else {
                return "Failed to Household.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function delete_template($TemplateID)
    {
        $checking_query = $this->PlsConnect()->prepare("SELECT 1 FROM notification_template WHERE template_id = :template_id LIMIT 1");
        $checking_query->bindParam(":template_id", $TemplateID);
        if ($checking_query->execute()) {
            if (!$checking_query->fetch()) {
                return "Template not found.";
            }
        }

        try {
            $query = $this->PlsConnect()->prepare("DELETE FROM notification_template WHERE template_id = :template_id");
            $query->bindParam(":template_id", $TemplateID);
            if ($query->execute()) {
                return 1;
            } else {
                return "Failed to delete template.";
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    /// Deleting Process


    //// Updating Process
    protected function update_polygon($polygonId, $coordinates)
    {
        try {
            $checking_query = $this->PlsConnect()->prepare(
                "SELECT 1 FROM area_polygon WHERE polygon_id = :polygon_id LIMIT 1"
            );
            if ($checking_query->execute([':polygon_id' => $polygonId])) {
                if (!$checking_query->fetch()) {
                    return [
                        'message' => 'Polygon not found.',
                    ];
                }
            }
            $query = $this->PlsConnect()->prepare("UPDATE area_polygon SET coordinates = :coordinates WHERE polygon_id = :polygon_id");
            $query->bindParam(":coordinates", $coordinates);
            $query->bindParam(":polygon_id", $polygonId);
            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Polygon updated successfully.',
                ];
            } else {
                return [
                    'message' => 'Failed to update polygon.',
                ];
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function update_category($CategoryID, $CategoryName, $CategoryLevelList)
    {
        $pdo = $this->PlsConnect();
        try {
            // Decode once here
            $CategoryLevelList = json_decode($CategoryLevelList, true);
            if (!is_array($CategoryLevelList)) {
                return ['message' => 'Invalid CategoryLevelList JSON'];
            }
            // Check if category exists
            $checking_query = $pdo->prepare(
                "SELECT 1 FROM category_name WHERE category_id = :category_id LIMIT 1"
            );
            $checking_query->bindParam(":category_id", $CategoryID);
            $checking_query->execute();
            if (!$checking_query->fetch()) {
                return ['message' => 'Category not found.'];
            }

            // Check for duplicate category name
            $duplicate_check_query = $pdo->prepare(
                "SELECT 1 FROM category_name WHERE category_name = :category_name AND category_id != :category_id LIMIT 1"
            );
            $duplicate_check_query->bindParam(":category_name", $CategoryName);
            $duplicate_check_query->bindParam(":category_id", $CategoryID);
            $duplicate_check_query->execute();
            if ($duplicate_check_query->fetch()) {
                return ['message' => 'Category Name is already used.'];
            }

            // Start transaction
            $pdo->beginTransaction();

            // Update category name
            $updateQuery = $pdo->prepare(
                "UPDATE category_name SET category_name = :category_name WHERE category_id = :category_id"
            );
            $updateQuery->bindParam(":category_name", $CategoryName);
            $updateQuery->bindParam(":category_id", $CategoryID);
            $updateQuery->execute();

            // Delete existing levels
            $deleteLevelsQuery = $pdo->prepare(
                "DELETE FROM category_list_level WHERE category_id = :category_id"
            );
            $deleteLevelsQuery->bindParam(":category_id", $CategoryID);
            $deleteLevelsQuery->execute();

            // // Insert new levels
            $insertLevelQuery = $pdo->prepare(
                "INSERT INTO category_list_level (category_id, category_level_name, category_level_color) 
             VALUES (:category_id, :level_name, :level_color)"
            );

            foreach ($CategoryLevelList as $level) {
                $insertLevelQuery->bindParam(":category_id", $CategoryID);
                $insertLevelQuery->bindParam(":level_name", $level['LevelName']);
                $insertLevelQuery->bindParam(":level_color", $level['Color']);
                $insertLevelQuery->execute();
            }
            // Commit transaction
            $pdo->commit();

            return ['status' => 200, 'message' => 'Category updated successfully.'];
        } catch (PDOException $error) {
            // Rollback transaction on error
            $pdo->rollback();
            return ['message' => 'Error updating category: ' . $error->getMessage()];
        }
    }


    protected function update_area_setup($category_area_id, $polygon_id, $category_coords, $CategoryID, $CategoryLevel)
    {
        try {
            $checking_query = $this->PlsConnect()->prepare(
                "SELECT 1 FROM category_area WHERE category_area_id = :category_area_id LIMIT 1"
            );
            if ($checking_query->execute([':category_area_id' => $category_area_id])) {
                if (!$checking_query->fetch()) {
                    return [
                        'message' => 'Area setup not found.',
                    ];
                }
            }
            $query = $this->PlsConnect()->prepare("UPDATE category_area SET polygon_id = :polygon_id, category_coordinates = :category_coords, category_id = :category_name, category_level_id = :category_level WHERE category_area_id = :category_area_id");
            $query->bindParam(":polygon_id", $polygon_id);
            $query->bindParam(":category_coords", $category_coords);
            $query->bindParam(":category_name", $CategoryID);
            $query->bindParam(":category_level", $CategoryLevel);
            $query->bindParam(":category_area_id", $category_area_id);
            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Area setup updated successfully.',
                ];
            } else {
                return [
                    'message' => 'Failed to update area setup.',
                ];
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function update_purok_sitio($PurokUniqueId, $PurokName)
    {
        try {
            $checking_query = $this->PlsConnect()->prepare(
                "SELECT 1 FROM purok_sitio_list WHERE purok_sitio_id = :purok_id LIMIT 1"
            );
            $checking_query->bindParam(":purok_id", $PurokUniqueId);
            if ($checking_query->execute()) {
                if (!$checking_query->fetch()) {
                    return [
                        'message' => 'Purok/Sitio not found.',
                    ];
                }
            }
            $query = $this->PlsConnect()->prepare("UPDATE purok_sitio_list SET purok_sitio_name = :purok_name WHERE purok_sitio_id = :purok_id");
            $query->bindParam(":purok_name", $PurokName);
            $query->bindParam(":purok_id", $PurokUniqueId);
            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Purok/Sitio updated successfully.',
                ];
            } else {
                return [
                    'message' => 'Failed to update Purok/Sitio.',
                ];
            }
        } catch (PDOException $error) {
            return $error->getMessage();
        }
    }

    protected function update_personal_informdation(
        $PersonUniqueID,
        $PhilSysID,
        $LastName,
        $FirstName,
        $MiddleName,
        $Suffix,
        $Birdthdate,
        $BirthPlace,
        $Sex,
        $CivilStatus,
        $Religion,
        $ResidentialAddress,
        $Citizenship,
        $Profession,
        $ContactNo,
        $EmailAddress,
        $HighestAttainmentEducation,
        $HighestAttainmentEducationSpecific,
        $TypeOfDisability,
        $TypeOfDisabilityOthers
    ) {
        try {
            // 1) Check if person_unique_id exists
            $checking_query = $this->PlsConnect()->prepare(
                "SELECT 1 FROM individual_records_list WHERE person_unique_id = :person_unique_id LIMIT 1"
            );
            $checking_query->bindParam(":person_unique_id", $PersonUniqueID);
            $checking_query->execute();
            if (!$checking_query->fetch()) {
                return [
                    'status' => 404,
                    'message' => 'Personal Information of this data is not found',
                ];
            }

            // 2) Check email uniqueness (only if changed / if email exists for other person)
            if (!empty($EmailAddress)) {
                $checkingEmail = $this->PlsConnect()->prepare(
                    "SELECT 1 FROM individual_records_list WHERE email_address = :email_address AND person_unique_id != :person_unique_id LIMIT 1"
                );
                $checkingEmail->bindParam(':email_address', $EmailAddress);
                $checkingEmail->bindParam(':person_unique_id', $PersonUniqueID);
                $checkingEmail->execute();

                if ($checkingEmail->fetch()) {
                    return [
                        'status' => 409,
                        'message' => 'Email address is already use',
                    ];
                }
            }

            // 3) Update record
            $query = $this->PlsConnect()->prepare(
                "UPDATE individual_records_list SET
                    phil_sys_id = :phil_sys_id,
                    last_name = :last_name,
                    first_name = :first_name,
                    middle_name = :middle_name,
                    suffix = :suffix,
                    birdthdate = :birdthdate,
                    birth_place = :birth_place,
                    sex = :sex,
                    civil_status = :civil_status,
                    religion = :religion,
                    residential_address = :residential_address,
                    citizenship = :citizenship,
                    profession = :profession,
                    contact_no = :contact_no,
                    email_address = :email_address,
                    highest_attainment_education = :highest_attainment_education,
                    highest_attainment_education_specific = :highest_attainment_education_specific,
                    type_of_disability = :type_of_disability,
                    type_of_disability_others = :type_of_disability_others
                 WHERE person_unique_id = :person_unique_id"
            );

            $query->bindParam(':person_unique_id', $PersonUniqueID);
            $query->bindParam(':phil_sys_id', $PhilSysID);
            $query->bindParam(':last_name', $LastName);
            $query->bindParam(':first_name', $FirstName);
            $query->bindParam(':middle_name', $MiddleName);
            $query->bindParam(':suffix', $Suffix);
            $query->bindParam(':birdthdate', $Birdthdate);
            $query->bindParam(':birth_place', $BirthPlace);
            $query->bindParam(':sex', $Sex);
            $query->bindParam(':civil_status', $CivilStatus);
            $query->bindParam(':religion', $Religion);
            $query->bindParam(':residential_address', $ResidentialAddress);
            $query->bindParam(':citizenship', $Citizenship);
            $query->bindParam(':profession', $Profession);
            $query->bindParam(':contact_no', $ContactNo);
            $query->bindParam(':email_address', $EmailAddress);
            $query->bindParam(':highest_attainment_education', $HighestAttainmentEducation);
            $query->bindParam(':highest_attainment_education_specific', $HighestAttainmentEducationSpecific);
            $query->bindParam(':type_of_disability', $TypeOfDisability);
            $query->bindParam(':type_of_disability_others', $TypeOfDisabilityOthers);

            if ($query->execute()) {
                return [
                    'status' => 200,
                    'message' => 'Personal information updated successfully.',
                ];
            }

            return [
                'status' => 500,
                'message' => 'Failed to update personal information.',
            ];
        } catch (PDOException $error) {
            return [
                'status' => 500,
                'message' => $error->getMessage(),
            ];
        }
    }


    protected function update_household_member($HouseHoldID, $HouseHoldCoord, $HouseHoldNumber, $HouseHoldPurokSitio, $HouseHoldMember)
    {
        $pdo = $this->PlsConnect();
        try {
            // Decode once here
            $HouseHoldMember = json_decode($HouseHoldMember, true);
            if (!is_array($HouseHoldMember)) {
                return ['message' => 'Invalid HouseHoldMember JSON'];
            }
            // Check if category exists
            $checking_query = $pdo->prepare(
                "SELECT 1 FROM household_list WHERE houshold_id = :houshold_id LIMIT 1"
            );
            $checking_query->bindParam(":houshold_id", $HouseHoldID);
            $checking_query->execute();
            if (!$checking_query->fetch()) {
                return ['message' => 'Household not found.'];
            }

            // Check for duplicate category name
            $duplicate_check_query = $pdo->prepare(
                "SELECT 1 FROM household_list WHERE houshold_id = :houshold_id AND household_number != :household_number LIMIT 1"
            );
            $duplicate_check_query->bindParam(":houshold_id", $CategoryName);
            $duplicate_check_query->bindParam(":household_number", $HouseHoldNumber);
            $duplicate_check_query->execute();
            if ($duplicate_check_query->fetch()) {
                return ['message' => 'Household Number is already used.'];
            }

            // Start transaction
            $pdo->beginTransaction();
            // Update category name
            $updateQuery = $pdo->prepare(
                "UPDATE `household_list` SET `household_coord`=:household_coord,`household_number`=:household_number,`purok_sitio_id`=:purok_sitio_id WHERE `houshold_id`=:houshold_id"
            );
            $updateQuery->bindParam(":household_coord", $HouseHoldCoord);
            $updateQuery->bindParam(":household_number", $HouseHoldNumber);
            $updateQuery->bindParam(":purok_sitio_id", $HouseHoldPurokSitio);
            $updateQuery->bindParam(":houshold_id", $HouseHoldID);
            $updateQuery->execute();

            // Delete existing levels
            $deleteLevelsQuery = $pdo->prepare(
                "DELETE FROM household_member_list WHERE household_number = :household_number"
            );
            $deleteLevelsQuery->bindParam(":household_number", $HouseHoldID);
            $deleteLevelsQuery->execute();
            // // Insert new levels
            $insertLevelQuery = $pdo->prepare(
                "INSERT INTO household_member_list (`household_number`, `person_unique_id`, `family_order`) 
             VALUES (:household_number, :person_unique_id, :family_order)"
            );

            foreach ($HouseHoldMember as $HouseHoldMemberList) {
                $insertLevelQuery->bindParam(":household_number", $HouseHoldID);
                $insertLevelQuery->bindParam(":person_unique_id", $HouseHoldMemberList['person_unique_id']);
                $insertLevelQuery->bindParam(":family_order", $HouseHoldMemberList['family_order']);
                $insertLevelQuery->execute();
            }
            // Commit transaction
            $pdo->commit();
            return ['status' => 200, 'message' => 'Household updated successfully.'];
        } catch (PDOException $error) {
            // Rollback transaction on error
            $pdo->rollback();
            return ['message' => 'Error updating Household: ' . $error->getMessage()];
        }
    }

    protected function update_template_notif($template_id, $TemplateName, $categoryID, $CategoryLevel, $TemplateMessage)
    {
        $pdo = $this->PlsConnect();
        try {
            // 1) Check if person_unique_id exists
            $checking_query = $pdo->prepare(
                "SELECT 1 FROM notification_template WHERE template_id = :template_id LIMIT 1"
            );
            $checking_query->bindParam(":template_id", $template_id);
            $checking_query->execute();
            if (!$checking_query->fetch()) {
                return [
                    'status' => 404,
                    'message' => 'Notificaiton Template of this data is not found',
                ];
            }

            // 2) Check Template Name (only if changed)
            if (!empty($TemplateName)) {
                $checkingEmail = $pdo->prepare(
                    "SELECT 1 FROM notification_template WHERE TemplateName = :TemplateName AND template_id != :template_id LIMIT 1"
                );
                $checkingEmail->bindParam(':TemplateName', $TemplateName);
                $checkingEmail->bindParam(':template_id', $template_id);
                $checkingEmail->execute();

                if ($checkingEmail->fetch()) {
                    return [
                        'status' => 409,
                        'message' => 'Notification Template Name is already use',
                    ];
                }
            }
            $pdo->beginTransaction();
            $update = $pdo->prepare("UPDATE `notification_template` SET 
                TemplateName= :TemplateName,
                categoryID= :categoryID,
                CategoryLevel= :CategoryLevel,
                TemplateMessage= :TemplateMessage
                 WHERE template_id = :template_id
            ");
            $update->bindParam(":TemplateName", $TemplateName);
            $update->bindParam(":categoryID", $categoryID);
            $update->bindParam(":CategoryLevel", $CategoryLevel);
            $update->bindParam(":TemplateMessage", $TemplateMessage);
            $update->bindParam(":template_id", $template_id);
            $update->execute();
            $pdo->commit();
            return ['status' => 200, 'message' => 'Notifcation Template updated successfully.'];
        } catch (PDOException $error) {
            // Rollback transaction on error
            $pdo->rollback();
            return ['message' => 'Error updating Household: ' . $error->getMessage()];
        }
    }

    /// Updating Process
}
