<?php
// Sql.php

class ArchiveSql {
    /**
     * Generates the optimized dynamic subquery based on user permissions.
     * Regular agents only scan rows linked to their ID via their parent tables.
     */
    public static function getSubquery(string $userType, ?string $userId): string {
        $agentCondition = "";
        
        if ($userType === 'agent' && !empty($userId)) {
            $agentCondition = " WHERE parent.agent_id = " . self::escapeString($userId);
        }

        return "
            SELECT p.id, p.demande_id, p.date_heur, p.chemin_pdf, 'naissance' as type 
            FROM productions_naissances p
            INNER JOIN demande_naisances parent ON p.demande_id = parent.id
            $agentCondition
            
            UNION ALL
            
            SELECT p.id, p.demande_id, p.date_heur, p.chemin_pdf, 'mariage' as type 
            FROM productions_mariage p
            INNER JOIN demande_mariage parent ON p.demande_id = parent.id
            $agentCondition
            
            UNION ALL
            
            SELECT p.id, p.demande_id, p.date_heur, p.chemin_pdf, 'deces' as type 
            FROM productions_deces p
            INNER JOIN demande_deces parent ON p.demande_id = parent.id
            $agentCondition
        ";
    }

    /**
     * Generates the main data selection query containing limit thresholds.
     */
    public static function getMainSql(string $subquery, string $whereClause, int $limit, int $offset): string {
        return "SELECT * FROM ($subquery) AS combined_archives $whereClause 
                ORDER BY date_heur DESC 
                LIMIT $limit OFFSET $offset";
    }

    /**
     * Basic internal escaping for safety within subquery text structure injection.
     */
    private static function escapeString(string $value): string {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}


class ListDossierSql {
    /**
     * Generates the subquery containing all demand types, filtered by agent if required.
     */
    public static function getSubquery(string $userType): string {
        // If regular agent, filter the subqueries by their agent_id
        $agentCondition = "";
        if ($userType === 'agent') {
            $agentCondition = " WHERE agent_id = :user_id ";
        }

        return "
            SELECT id, dossier_id, status FROM demande_naisances $agentCondition
            UNION ALL
            SELECT id, dossier_id, status FROM demande_mariage $agentCondition
            UNION ALL
            SELECT id, dossier_id, status FROM demande_deces $agentCondition
        ";
    }

    /**
     * Generates the total rows count query.
     */
    public static function getCountSql(string $subquery, string $searchQuery, string $userType): string {
        // If agent, we restrict the main dossier selection to only dossiers that have matching rows in our subquery
        if ($userType === 'agent') {
            $joinCondition = " INNER JOIN ($subquery) AS filtered_demands ON d.id = filtered_demands.dossier_id ";
            return "SELECT COUNT(DISTINCT d.id) FROM dossier d $joinCondition $searchQuery";
        }

        // Super agents just scan the standard dossier table
        return "SELECT COUNT(*) FROM dossier d $searchQuery";
    }

    /**
     * Generates the main complex query with dynamic subquery parameters, sorting, and pagination.
     */
    public static function getMainSql(string $subquery, string $searchQuery, string $userType, int $limit, int $offset): string {
        // For standard agents, turn LEFT JOIN into INNER JOIN so they don't see empty dossiers belonging to others
        $joinType = ($userType === 'agent') ? "INNER JOIN" : "LEFT JOIN";

        return "
            SELECT 
                d.*,
                COUNT(all_demands.id) as total_count,
                SUM(CASE WHEN all_demands.status IN ('traiter_trouver', 'traiter_non_trouver') THEN 1 ELSE 0 END) as processed_count
            FROM dossier d
            $joinType ($subquery) AS all_demands ON d.id = all_demands.dossier_id
            $searchQuery
            GROUP BY d.id
            ORDER BY d.id DESC
            LIMIT $limit OFFSET $offset";
    }
}





class HistorySql {
    /**
     * Build dynamic where condition array and bind parameters safely
     */
    public static function buildFilters(string $userType, ?string $userId, array $getParams): array {
        $conditions = [];
        $params = [];

        // Condition 1: Role-based filtering
        if ($userType === 'agent' && !empty($userId)) {
            $conditions[] = "agent_id = :agent_id";
            $params[':agent_id'] = $userId;
        } // If 'super_agent', no condition is appended, allowing access to all rows.

        // Condition 2: Start Date
        if (!empty($getParams['start_date'])) {
            $conditions[] = "DATE(date_heur) >= :start_date";
            $params[':start_date'] = $getParams['start_date'];
        }

        // Condition 3: End Date
        if (!empty($getParams['end_date'])) {
            $conditions[] = "DATE(date_heur) <= :end_date";
            $params[':end_date'] = $getParams['end_date'];
        }

        // Condition 4: Action Keyword Matching
        if (!empty($getParams['action_type'])) {
            $conditions[] = "type_action LIKE :type_action";
            $params[':type_action'] = "%" . $getParams['action_type'] . "%";
        }

        // Convert to ready-to-use string
        $whereClause = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";

        return [
            'where'  => $whereClause,
            'params' => $params
        ];
    }

    /**
     * Total Row Count Query
     */
    public static function getCountSql(string $whereClause): string {
        return "SELECT COUNT(*) FROM actions $whereClause";
    }

    /**
     * Paginated Main Select Query
     */
  public static function getMainSql(string $whereClause, int $limit, int $offset): string {
    return "
        SELECT h.*, 
               CONCAT(a.nom, ' ', a.prenom) AS traite_par, 
               a.sigle 
        FROM actions h
        LEFT JOIN agent a ON h.agent_id = a.id
        $whereClause 
        ORDER BY h.date_heur DESC 
        LIMIT $limit OFFSET $offset";
}
}




class StatsSql {
    public static function getStatsSql(string $userType): string {
        // Définir la clause WHERE de base
        $whereClause = ($userType === 'agent') ? " WHERE agent_id = :agent_id" : "";
        
        // Pour les statuts, on ajoute une condition sur le statut
        // Si c'est un agent, on ajoute l'AND agent_id
        $andAgent = ($userType === 'agent') ? " AND agent_id = :agent_id" : "";

        return "
            SELECT 
                -- Totaux par type
                (SELECT COUNT(*) FROM demande_naisances{$whereClause}) as total_nais,
                (SELECT COUNT(*) FROM demande_mariage{$whereClause}) as total_mar,
                (SELECT COUNT(*) FROM demande_deces{$whereClause}) as total_dec,
                
                -- Trouvés par type
                (SELECT COUNT(*) FROM demande_naisances WHERE status = 'traiter_trouver'{$andAgent}) as nais_trouver,
                (SELECT COUNT(*) FROM demande_mariage WHERE status = 'traiter_trouver'{$andAgent}) as mar_trouver,
                (SELECT COUNT(*) FROM demande_deces WHERE status = 'traiter_trouver'{$andAgent}) as dec_trouver,
                
                -- Non Trouvés par type
                (SELECT COUNT(*) FROM demande_naisances WHERE status = 'traiter_non_trouver'{$andAgent}) as nais_non_trouver,
                (SELECT COUNT(*) FROM demande_mariage WHERE status = 'traiter_non_trouver'{$andAgent}) as mar_non_trouver,
                (SELECT COUNT(*) FROM demande_deces WHERE status = 'traiter_non_trouver'{$andAgent}) as dec_non_trouver,

                -- Global Attente
                (SELECT COUNT(*) FROM (
                    SELECT status, agent_id FROM demande_naisances
                    UNION ALL SELECT status, agent_id FROM demande_mariage
                    UNION ALL SELECT status, agent_id FROM demande_deces
                ) AS t WHERE status = 'En attente'{$andAgent}) as total_attente
        ";
    }
}