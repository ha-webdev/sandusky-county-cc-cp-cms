var STR_PAD_LEFT = 1;
var STR_PAD_RIGHT = 2;
var STR_PAD_BOTH = 3;

// Values used by the timed functions
//    days:        Which days of the week (0-6) should this event trigger.
//                 Leave blank for all.
//    begin:       The timestamp (hhmmss) of the time when this event should
//                 begin triggering.
//    end:         The timestamp (hhmmss) of the time when this event should
//                 stop triggering.
//    last:        The epoch timestamp of when this event last triggered. This
//                 is defined here merely as a placeholder and should be set
//                 to zero (0)
//    frequency:   How often, in seconds, this event should trigger. Set to
//                 zero (0) to disable this event.
var $timerDefinitions = {
    checkSession: {
        days:'',
        begin:'',
        end:'',
        last:0,
        frequency:5,
        calledFunction:checkSession,
        functionArgument:''
    },
    clearMessages: {
        days:'',
        begin:'',
        end:'',
        last:0,
        frequency:1,
        calledFunction:clearMessages,
        functionArgument:''
    },
    timedSessionClose: {
        days:'',
        begin:'',
        end:'',
        last:'',
        frequency:1,
        calledFunction:timedSessionClose,
        functionArgument:''
    }
};


var currentEpoch = Math.floor((new Date).getTime()/1000);
var key = '';
var $messageArea = '';
var sessionCloseEpoch = '';
var $sessionMessageArea = '';

$(document).ready(function() {

    $.ajaxSetup({
        timeout: 5000,
        type: 'POST'
    });

    $messageArea = $('.col-message');
    $sessionMessageArea = $('.col-session-message');
    key = $('input[name="key"]').val();
    $messageArea.find('.alert').hide();

    // Display an auto-show modals on the page
    $('.modal-show').modal('show');

    // Set any tooltips to display
    $('body').tooltip({
        selector: '[data-toggle="tooltip"]',
        container: 'body'
    });

    heartbeat();

    // When the window is closed, hit the server to close this file utility
    // session.
    $(window).unload(function() {

        closeSession(key, true);

    });

    // When the close-other-session button is clicked, close the other session
    // and reload the current page.
    $('.btn-close-session').click(function(event) {

        closeSession($(this).attr('data-key'), true);

    });

    Dropzone.options.formDropzone = {

        paramName: 'uploadFile',
        acceptedFiles: $('input[name="acceptedFilePattern"]').val(),
        init: function() {

            this.on('success', function(status, response) {

                if (response === 'SUCCESS' || response === 'SUCCESS-CLOSE') {

                    // Display the success message
                    showStatusMessage('Your file was successfully saved.', 'SUCCESS');

                    if (response === 'SUCCESS-CLOSE') {

                        sessionCloseEpoch = currentEpoch + 5;

                    }

                } else if (response === 'FAIL') {

                    // Display the failure message
                    showStatusMessage('Your file could not be saved.', 'FAIL');

                } else if (response === 'RELOAD_PAGE') {

                    parent.window.location.reload();

                }

            });

        }

    };

    $('.container-upload-file-list').on('click', '.btn', function() {

        $.ajax({
            url: '/file-utility/upload/save/',
            data: {
                fileName: $(this).attr('data-file-name'),
                key: key
            },
            dataType: 'html',
            cache: false,
            success: function (response) {

                if (response === 'SUCCESS') {

                    // Display the success message
                    showStatusMessage('Your file was successfully saved.', 'SUCCESS');

                } else {

                    // Display the failure message
                    showStatusMessage('Your file could not be saved.', 'FAIL');

                }

            },
            error: function () {

                $('#modalError .modal-body').html('There was an error saving your file.');
                $('#modalError').modal('show');

            }

        });

    });

    $('.container-file-list').on('click', '.btn-preview', function() {

        $.ajax({
            url: '/file-utility/preview-code/',
            data: {
                fileName: $(this).attr('data-file-name'),
                key: $(this).attr('data-key')
            },
            dataType: 'html',
            cache: false,
            success: function (response) {

                $('#modalPreview .modal-body').html(response);
                $('#modalPreview').modal('show');

            },
            error: function () {

                $('#modalError .modal-body').html('There was a problem previewing your file.');
                $('#modalError').modal('show');

            }

        });

    });

    $('.container-file-list').on('click', '.btn-download', function() {

        window.open(
            '/file-utility/download/' + $(this).attr('data-key')
            + '/' + $(this).attr('data-file-name') + '/',
            '_downloadWindow'
        );

    });

    // Displays the status message by adding an appropriate alert to the
    // message container with the provided text. The epoch when the message
    // was displayed is added to the message so it can be removed after a
    // few seconds.
    function showStatusMessage(text, type) {

        $('<div class="alert alert-' + (type === 'SUCCESS' ? 'success' : 'danger') + '">' + text + '</div>')
            .attr('data-epoch-added', currentEpoch)
            .hide().appendTo($messageArea).slideDown('fast');

    }

});

// Check the server to determine if the current session is still active.  If
// not, reload the current page so the user knows the session is closed.
function checkSession()
{

    if (key === '' || typeof(key) === 'undefined') {

        return;

    }

    $.ajax({
        url: '/file-utility/session-check/' + key + '/',
        dataType: 'html',
        cache: false,
        success: function (response) {

            if (response === 'SESSION_CLOSED') {

                parent.window.location.reload();

            }

        },
        error: function () {

            // There was a problem closing the session.

        }

    });

}

function closeSession(key)
{

    console.log(key);

    $.ajax({
        url: '/file-utility/close/' + key + '/',
        dataType: 'html',
        cache: false,
        success: function (response) {

            // The session was successfully closed.

            parent.window.location.reload();

        },
        error: function () {

            // There was a problem closing the session.

            parent.window.location.reload();

        }

    });

}

// Clears individual messages in the message area after they've been visible
// for 5 seconds.
function clearMessages()
{

    $messageArea.find('.alert').each(function() {

        var epochAdded = $(this).attr('data-epoch-added');

        if ((currentEpoch - epochAdded) > 5) {

            $(this).slideUp('fast', function() {

                $(this).remove();

            })

        }

    });

}

function timedSessionClose()
{

    if (sessionCloseEpoch === '') {

        return;

    }

    var difference = currentEpoch - sessionCloseEpoch;

    if (difference > -15 && difference < 0) {

        $sessionMessageArea.html('session closing in ' + Math.abs(difference));

    } else if (difference >= 0) {

        parent.window.location = '/file-utility/close-success/' + key + '/'

    }

}


// The heartbeat function handles all the timed events
function heartbeat()
{

    var now = new Date();

    // Get the current epoch timestamp
    currentEpoch = Math.floor(now.getTime()/1000);

    // Get the current day of the week
    var currentDOW = now.getDay();

    // Get the current datestamp
    // var currentDatestamp = now.getFullYear()
    //     + '' + pad((now.getMonth() + 1), 2, '0', STR_PAD_LEFT)
    //     + '' + pad(now.getDate(), 2, '0', STR_PAD_LEFT);

    // Get the current timestamp
    var currentTimestamp = pad(now.getHours(), 2, '0', STR_PAD_LEFT)
        + '' + pad(now.getMinutes(), 2, '0', STR_PAD_LEFT)
        + '' + pad(now.getSeconds(), 2, '0', STR_PAD_LEFT);



    // Loop through the timer definitions to determine if action needs to be
    // taken.
    for (var mainKey in $timerDefinitions) {

        if ($timerDefinitions.hasOwnProperty(mainKey)) {

            // Assign this definition to a container with a shorter name.
            var $definition = $timerDefinitions[mainKey];

            // Initiate the various condition flags.
            var dayOk = false;
            var timeBeginOk = false;
            var timeEndOk = false;
            var frequencyOk = false;

            // Determine if this event's day of the week conditions are met.
            if ($definition['days'] === ''
                || $definition['days'].indexOf(currentDOW) > -1
            ) {

                dayOk = true;

            }

            // Beginning time condition
            if ($definition['begin'] === ''
                || $definition['begin'] <= currentTimestamp
            ) {

                timeBeginOk = true;

            }


            // Ending time condition
            if ($definition['end'] === ''
                || $definition['end'] >= currentTimestamp
            ) {

                timeEndOk = true;

            }

            // Frequency condition
            if ((currentEpoch-$definition['last']) >= $definition['frequency']
                && $definition['frequency'] > 0
            ) {

                frequencyOk = true;

            }

            // If all the conditions are met, set this event's last run time
            // as the current epoch timestamp and execute the event's function.
            if (dayOk && timeBeginOk && timeEndOk && frequencyOk) {

                $timerDefinitions[mainKey]['last'] = currentEpoch;

                $definition['calledFunction']($definition['functionArgument']);

            }

        }

    }

    // Call this function every second.
    setTimeout('heartbeat()', 1000);

}

function pad(str, len, pad, dir) {
    var padLen;
    var stringLength = str.toString().length;

    if (typeof(len) === 'undefined') { len = 0; }
    if (typeof(pad) === 'undefined') { pad = ' '; }
    if (typeof(dir) === 'undefined') { dir = STR_PAD_RIGHT; }

    if (len + 1 >= stringLength) {

        switch (dir){
            case 1:
                str = new Array(len + 1 - stringLength).join(pad) + str;
                break;

            case 3:
                var right = Math.ceil((padLen = len - stringLength) / 2);
                var left = padLen - right;
                str = new Array(left+1).join(pad) + str + new Array(right+1).join(pad);
                break;

            default:
                str = str + new Array(len + 1 - stringLength).join(pad);
                break;
        }

    }

    return str;

}