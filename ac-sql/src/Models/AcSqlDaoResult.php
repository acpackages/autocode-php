<?php
namespace AcSql\Models;

require_once __DIR__.'./../../../autocode/vendor/autoload.php';
use Autocode\Annotaions\AcBindJsonProperty;
use Autocode\Models\AcResult;
use AcDataDictionary\Enums\AcEnumDDRowOperation;


class AcSqlDaoResult extends AcResult {
    const KEY_ROWS = 'rows';
    const KEY_AFFECTED_ROWS_COUNT = 'affectedRowsCount';
    const KEY_LAST_INSERTED_ID = 'lastInsertedId';
    const KEY_OPERATION = 'operation';
    const KEY_PRIMARY_KEY_COLUMN = 'primaryKeyColumn';
    const KEY_PRIMARY_KEY_VALUE = 'primaryKeyValue';
    const KEY_TOTAL_ROWS = 'totalRows';

    public array $rows = [];

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_AFFECTED_ROWS_COUNT)]
    public ?int $affectedRowsCount = null;

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_LAST_INSERTED_ID)]
    public ?int $lastInsertedId = null;

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_LAST_INSERTED_ID)]
    public mixed $lastInsertedIds = null;
    public AcEnumDDRowOperation $operation = AcEnumDDRowOperation::Unknown;

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_PRIMARY_KEY_COLUMN)]
    public ?string $primaryKeyColumn = null;

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_PRIMARY_KEY_VALUE)]
    public mixed $primaryKeyValue = null;

    #[AcBindJsonProperty(key: AcSqlDaoResult::KEY_TOTAL_ROWS)]
    public int $totalRows = 0;

    public function __construct(?AcEnumDDRowOperation $operation = AcEnumDDRowOperation::Unknown) {        
        $this->operation = $operation;       
    }

    public function hasAffectedRows(): bool {
        return $this->affectedRowsCount > 0;
    }


    public function hasRows(): bool {
        return count($this->rows) > 0;
    }

    public function rowsCount(): int {
        return count(value: $this->rows);
    }
}

?>