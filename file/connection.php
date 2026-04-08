<?php 
class Connection{

	protected $isConn;
	protected $datab;
	protected $transaction;
	protected $connectionType; // 'pdo' or 'mysqli'

	//un phpmyadmin    pass phpmyadmin     ip 				dbname
	public function __construct($username="root", $password ="", $host="localhost", $dbname="flightmatrix", $options = []){
		
		$this->isConn = TRUE;
		$this->connectionType = 'pdo';
		
		// Try PDO first
		try{
			$this->datab = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8", $username, $password, $options);
			$this->datab->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$this->transaction = $this->datab;
			$this->datab->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
			//echo 'Connected Successfully with PDO!!!';

		}catch(PDOException $e){
			// PDO failed, try MySQLi fallback
			try {
				$this->connectionType = 'mysqli';
				$this->datab = new mysqli($host, $username, $password, $dbname);
				
				if ($this->datab->connect_error) {
					throw new Exception("MySQLi Connection failed: " . $this->datab->connect_error);
				}
				
				$this->datab->set_charset("utf8");
				$this->transaction = $this->datab;
				//echo 'Connected Successfully with MySQLi!!!';
				
			} catch (Exception $e) {
				throw new Exception("Database connection failed (PDO: " . $e->getMessage() . ")");
			}
		}

	}//endDefaultConstructor
 

	//disconnect from db
	public function Disconnect(){
		if ($this->connectionType === 'mysqli') {
			$this->datab->close();
		} else {
			$this->datab = NULL;
		}
		$this->isConn = FALSE;
	}//endDisconnectFunction

	//execute prepared statement with bound parameters
	public function executeQuery($sql, $params = []){
		try {
			if ($this->connectionType === 'mysqli') {
				return $this->executeMySQLiQuery($sql, $params);
			} else {
				$stmt = $this->datab->prepare($sql);
				$stmt->execute($params);
				return $stmt;
			}
		} catch (Exception $e) {
			throw new Exception("Query Error: " . $e->getMessage());
		}
	}//endExecuteQuery

	// Helper method for MySQLi prepared statements
	private function executeMySQLiQuery($sql, $params = []) {
		// Convert named parameters (:param) to positional parameters (?)
		$paramNames = [];
		$sql = preg_replace_callback('/:([a-zA-Z_][a-zA-Z0-9_]*)/', function($matches) use (&$paramNames) {
			$paramNames[] = ':' . $matches[1];
			return '?';
		}, $sql);
		
		// Reorder params to match the new positional order
		$orderedParams = [];
		foreach ($paramNames as $name) {
			if (isset($params[$name])) {
				$orderedParams[] = $params[$name];
			}
		}
		
		$stmt = $this->datab->prepare($sql);
		
		if (!$stmt) {
			throw new Exception("Prepare Error: " . $this->datab->error);
		}
		
		if (!empty($orderedParams)) {
			// Build types string and values array
			$types = '';
			foreach ($orderedParams as $value) {
				if (is_int($value)) {
					$types .= 'i';
				} elseif (is_float($value)) {
					$types .= 'd';
				} else {
					$types .= 's';
				}
			}
			
			// Use call_user_func_array for variadic binding
			$bindParams = array_merge([$types], $orderedParams);
			call_user_func_array([$stmt, 'bind_param'], $this->refValues($bindParams));
		}
		
		if (!$stmt->execute()) {
			throw new Exception("Execute Error: " . $stmt->error);
		}
		
		return $stmt;
	}

	// Helper to create references for bind_param
	private function refValues($arr) {
		$refs = [];
		foreach ($arr as $key => $value) {
			$refs[$key] = &$arr[$key];
		}
		return $refs;
	}

	//fetch all results
	public function fetchAll($sql, $params = []){
		if ($this->connectionType === 'mysqli') {
			$stmt = $this->executeQuery($sql, $params);
			$result = $stmt->get_result();
			return $result->fetch_all(MYSQLI_ASSOC);
		} else {
			$stmt = $this->executeQuery($sql, $params);
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		}
	}//endFetchAll

	//fetch single row
	public function fetchOne($sql, $params = []){
		if ($this->connectionType === 'mysqli') {
			$stmt = $this->executeQuery($sql, $params);
			$result = $stmt->get_result();
			return $result->fetch_assoc();
		} else {
			$stmt = $this->executeQuery($sql, $params);
			return $stmt->fetch(PDO::FETCH_ASSOC);
		}
	}//endFetchOne

	//get last insert id
	public function getLastInsertId(){
		if ($this->connectionType === 'mysqli') {
			return $this->datab->insert_id;
		} else {
			return $this->datab->lastInsertId();
		}
	}//endGetLastInsertId

	//get row count from statement
	public function getRowCount($stmt){
		if ($this->connectionType === 'mysqli') {
			return $stmt->affected_rows;
		} else {
			return $stmt->rowCount();
		}
	}//endGetRowCount

	// Begin a transaction
	public function beginTransaction() {
		if ($this->connectionType === 'mysqli') {
			$this->datab->begin_transaction();
		} else {
			$this->datab->beginTransaction();
		}
	}

	// Commit a transaction
	public function commit() {
		if ($this->connectionType === 'mysqli') {
			$this->datab->commit();
		} else {
			$this->datab->commit();
		}
	}

	// Rollback a transaction
	public function rollback() {
		if ($this->connectionType === 'mysqli') {
			$this->datab->rollback();
		} else {
			$this->datab->rollBack();
		}
	}

}//endClassDatabase

 //$con = new Connection(); //for debugging only
//echo '	debug connection';
 ?>