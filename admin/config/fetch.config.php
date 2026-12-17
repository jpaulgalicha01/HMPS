<?php
class fetch extends controller
{
    public function loginUser($Uname, $Password)
    {
        $stmt  = $this->login_user($Uname, $Password);
        if ($stmt->rowCount() == 1) {
            $fetch = $stmt->fetch();
            setcookie("UserID", $fetch['userID'], 2147483647, '/');
            setcookie("TypeUser", 'administrator', 2147483647, '/');
            $data = [
                'status' => 200,
                'icon' => "success",
                'redirect' => "admin/index.php"
            ];
            echo json_encode($data);
            return false;
        } else {
            // Not Valid Credentials
            $data = [
                'status' => 302,
                'icon' => 'error',
                'message' => "Username/Password is not valid",
            ];
            echo json_encode($data);
            return false;
        }
    }
    public function CountPopulation()
    {

        $stmt = $this->count_population();
        if ($stmt->rowCount()) {
            echo $stmt->rowCount();
        } else {
            echo "0";
        }
    }

    public function CountHouseHold()
    {

        $stmt = $this->count_household();
        if ($stmt->rowCount()) {
            echo $stmt->rowCount();
        } else {
            echo "0";
        }
    }


    // public function getFamilyList()
    // {
    //     $stmt = $this->get_family_list();

    //     $response = [
    //         'status' => 200,
    //         'data' => $stmt,
    //     ];

    //     echo json_encode($response);
    //     return false;
    // }
    public function getPolygon()
    {
        $stmt = $this->get_polygon();
        $polygons = [];
        if ($stmt) {
            foreach ($stmt as $row) {
                $polygons[] = [
                    'id' => $row['polygon_id'],
                    'coordinates' => json_decode($row['coordinates']),
                ];
            }
        }
        echo json_encode($polygons);
        return false;
    }
    public function getCategoryList()
    {
        $stmt = $this->get_category_list();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }


    public function getCategoryDetailsWithID($CategoryID)
    {
        $stmt = $this->get_category_details_with_id($CategoryID);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getCategoryAll()
    {
        $stmt  = $this->get_category_all();
        return $stmt;
    }

    public function getCategoryLevelId($categoryID)
    {
        $stmt = $this->get_category_level_id($categoryID);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }
    public function getAreaSetupList($mainLayerId)
    {
        $stmt = $this->get_area_setup_list($mainLayerId);
        if (isset($stmt['status'])) {
            $response = [
                'status' => $stmt["status"],
                'message' => $stmt["message"]
            ];
        } else {
            $response = [
                'status' => 200,
                'data' => $stmt,
            ];
        }

        echo json_encode($response);
        return false;
    }
    public function getAllPurokSitioList()
    {
        $stmt = $this->get_all_purok_sitio_list();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getAllPersonalRecords($term,$fromHouseholdMember )
    {
        $stmt = $this->get_all_personal_records($term, $fromHouseholdMember);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }
    public function getRecordsWithID($PersonUniqueID)
    {
        $stmt = $this->get_records_with_id($PersonUniqueID);
        echo json_encode($stmt);
        return false;
    }
    public function getAllSitioPurok()
    {
        $stmt = $this->get_all_sitio_purok();
        return $stmt;
    }

    public function getHousholdList()
    {
        $stmt = $this->get_houshold_list(null, null, null);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getHousholdListWithCategory($categoryId, $filterType, $keyword)
    {
        $stmt = $this->get_houshold_list_with_category($categoryId, $filterType, $keyword);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function loadMarkers($HouseHoldID)
    {
        $stmt = $this->load_markers($HouseHoldID);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }
    public function fetchHousholdInfo($HouseholdID)
    {

        $stmt = $this->fetch_houshold_info($HouseholdID);
        if (isset($stmt['status'])) {
            $response = [
                'status' => $stmt["status"],
                'message' => $stmt["message"]
            ];
        } else {
            $response = [
                'status' => 200,
                'data' => $stmt,
            ];
        }
        echo json_encode($response);
        return false;
    }

    public function fetchingHouseholdCoords()
    {
        $stmt = $this->fetching_household_coords();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }


    public function fetchingHouseHoldInfo($CategoryID, $CategoryLevelID)
    {
        $stmt = $this->fetching_house_hold_info($CategoryID, $CategoryLevelID);
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getPwdCategory()
    {
        $stmt = $this->get_pwd_category();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getAgeCat()
    {
        $stmt = $this->get_age_cat();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }

    public function getAgePurokReport()
    {
        $result = $this->get_age_purok_report();
        if (isset($result['status']) && $result['status'] !== 200) {
            http_response_code($result['status']);
            echo json_encode($result);
            return false;
        }

        echo json_encode([
            'status' => 200,
            'data' => $result,
        ]);
        return false;
    }

    public function getAllTemplateMessage()
    {
        $stmt = $this->get_all_template_message();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }
    public function getTempleInfo($templateID)
    {
        $stmt = $this->get_temple_info($templateID);
        echo json_encode($stmt);
        return false;
    }
    public function getAllSmsHistory()
    {

        $stmt = $this->get_all_sms_history();
        $response = [
            'status' => 200,
            'data' => $stmt,
        ];
        echo json_encode($response);
        return false;
    }
}
