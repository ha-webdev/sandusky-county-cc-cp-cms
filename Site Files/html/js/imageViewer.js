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
    }
};


var currentEpoch = Math.floor((new Date).getTime()/1000);
var key = '';

$(document).ready(function() {

    $.ajaxSetup({
        timeout: 5000,
        type: 'POST'
    });

    var fetchPending = false;
    var $imageList = $('.container--image-list');

    key = $('input[name="key"]').val();

    // Display an auto-show modals on the page
    $('.modal-show').modal('show');

    // Set any tooltips to display
    $('body').tooltip({
        selector: '[data-toggle="tooltip"]',
        container: 'body'
    });

    heartbeat();

    loadNextChunk();

    // When scrolling the page, when the user gets to the third to last loaded
    // image preview, call the function to load the next chunk of images.
    $(window).scroll(function() {

        // The height of the individual image preview containers
        var imageHeight = $('.image-preview').height();

        // The total height of the image list
        var listHeight = $(document).height();

        // How far the user has scrolled into the list
        var listScroll = $(window).scrollTop();

        // The height of the viewable area of the list
        var viewHeight = $(window).height();

        if ((listScroll + viewHeight) > (listHeight - (imageHeight * 2))) {

            loadNextChunk();

        }

    });

    // Request the next chunk of images from the server and add them to the
    // bottom of the image list.
    function loadNextChunk()
    {

        if (fetchPending === true) {

            return;

        }

        fetchPending = true;

        var key = $('input[name="key"]').val();
        var chunk = $('input[name="chunk"]').val();
        var chunkSize = $('input[name="chunkSize"]').val();
        var fileCount = $('input[name="fileCount"]').val();

        // Calculate the starting image of this chunk request. If it exceeds
        // the total number of image files in the session, do not submit the
        // request to the server.
        if (chunk * chunkSize > fileCount) {

            fetchPending = false;
            return;

        }

        $.ajax({
            url: '/image-viewer/chunk/',
            data: {
                key: key,
                chunk: chunk
            },
            dataType: 'html',
            cache: false,
            success: function (response) {

                $imageList.append(response);
                $('input[name="chunk"]').val((chunk * 1) + 1);
                fetchPending = false;

            },
            error: function () {

                fetchPending = false;

            }

        });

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
        url: '/image-viewer/session-check/' + key + '/',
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