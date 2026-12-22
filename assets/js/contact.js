angular.module('contactApp', [])
    .controller('ContactCtrl', ['$scope', '$window', function ($scope, $window) {
        const initData = $window.CONTACT_INIT || {};

        $scope.topics = Array.isArray(initData.topics) ? initData.topics : [];
        $scope.form = {
            topic: initData.topic || '',
            message: initData.message || ''
        };
        $scope.isSubmitting = false;

        $scope.selectTopic = function (topic) {
            $scope.form.topic = topic;
        };

        $scope.onSubmit = function () {
            const formEl = document.getElementById('contactInquiryForm');
            if (formEl && typeof formEl.checkValidity === 'function' && !formEl.checkValidity()) {
                return;
            }
            $scope.isSubmitting = true;
        };
    }]);
