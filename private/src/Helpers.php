<?php
/**
 * Generates a 10-character unique, sortable ID.
 * Fits the CHAR(10) requirement in the new schema.
 */
function generate_unique_id() {
    $chars = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
    $now = new DateTime();
    
    // Time Components (Fixed mapping to characters)
    $year  = $chars[max(0, (int)$now->format('Y') - 2024)];
    $month = $chars[(int)$now->format('n')];  // 1-12
    $day   = $chars[(int)$now->format('j')];  // 1-31
    $hour  = $chars[(int)$now->format('G')];  // 0-23
    $min   = $chars[(int)$now->format('i')];  // 0-59
    $sec   = $chars[(int)$now->format('s')];  // 0-59
    
    // Randomization (To prevent collisions if two people save at the exact same second)
    $random = '';
    for ($i = 0; $i < 4; $i++) {
        $random .= $chars[random_int(0, 61)];
    }
    
    return $year . $month . $day . $hour . $min . $sec . $random;
}

//side bar class
function getSidebarClass($pageNames, $activePage) {
    $baseClasses = "block w-full px-6 py-4 font-bold text-black border-b border-gray-300 transition-colors";
    
    // Check if $pageNames is an array; if not, turn it into one
    $pagesArray = is_array($pageNames) ? $pageNames : [$pageNames];

    if (in_array($activePage, $pagesArray)) {
        // Active Style
        return $baseClasses . " bg-white shadow-sm";
    } else {
        // Inactive Style
        return $baseClasses . " bg-gray-100 hover:bg-gray-300";
    }
}

/**
 * Logs an action and automatically finds the preceding action ID.
 * * @param PDO    $db           Database connection
 * @param string $table_target The name of the table the object belongs to
 * @param string $agent_id     The ID of the user performing the action
 * @param string $type_action  The type of action (e.g., 'creation', 'modification')
 * @param string $objet_id     The ID of the specific record being acted upon
 */
function log_actions($db, $table_target, $agent_id, $type_action, $objet_id) {
    try {
        // 1. Find the last action performed on THIS object in THIS specific table
        $stmtLast = $db->prepare('
            SELECT id FROM actions 
            WHERE `table` = :table_name 
            AND objet_id = :objet_id 
            ORDER BY date_heur DESC, number DESC 
            LIMIT 1
        ');
        
        $stmtLast->execute([
            'table_name' => $table_target,
            'objet_id'   => $objet_id
        ]);
        
        $lastAction = $stmtLast->fetch(PDO::FETCH_ASSOC);

        // 2. Logic for 'precede': 
        // If an action exists, use its ID. 
        // If it's the first action ever, use the objet_id itself.
        $precede = $lastAction ? $lastAction['id'] : $objet_id;

        // 3. Generate new ID (Assuming your unique ID generator)
        $new_id = generate_unique_id(); 

        // 4. Insert into the actions table
        $stmtInsert = $db->prepare('
            INSERT INTO actions (id, `table`, agent_id, type_action, objet_id, precede) 
            VALUES (:id, :table, :agent_id, :type_action, :objet_id, :precede)
        ');

        $stmtInsert->execute([
            'id'          => $new_id,
            'table'       => $table_target,
            'agent_id'    => $agent_id,
            'type_action' => $type_action,
            'objet_id'    => $objet_id,
            'precede'     => $precede
        ]);

        return $new_id;

    } catch (PDOException $e) {
        error_log("Log Error: " . $e->getMessage());
        return false;
    }
}