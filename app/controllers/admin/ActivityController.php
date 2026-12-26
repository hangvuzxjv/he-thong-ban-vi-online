<?php
class ActivityController extends Controller {
    private $activityLogModel;

    public function __construct() {
        $this->activityLogModel = $this->model('ActivityLogModel');
    }

    public function index() {
        $filters = [
            'search' => $this->queryString('search'),
            'date_from' => $this->queryString('date_from'),
            'date_to' => $this->queryString('date_to')
        ];
        $error = '';

        foreach (['date_from', 'date_to'] as $dateField) {
            if ($filters[$dateField] !== '' && !$this->isValidDate($filters[$dateField])) {
                $error = 'Ngày lọc không hợp lệ.';
                $filters[$dateField] = '';
            }
        }
        if (strlen($filters['search']) > 120) {
            $error = 'Từ khóa tìm kiếm không được vượt quá 120 ký tự.';
            $filters['search'] = '';
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']) {
            $error = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $result = $this->activityLogModel->getAll($filters, $this->currentPage(), 25);
        $this->view('admin/activity/index', [
            'title' => 'Nhật ký hệ thống',
            'activities' => $result['items'],
            'pagination' => $result['pagination'],
            'filters' => $filters,
            'error' => $error
        ]);
    }

    private function isValidDate($value) {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value;
    }
}
