@component('mail::message')
# PCB Process Update Notification

Dear Team,

The PCB process has been **updated successfully** with the following details:

- **Location:** {{ $data['loc'] }}
- **Process:** {{ $data['process'] }}
- **Apply Date:** {{ $data['applyDate'] }}
- **Comments:** {{ $data['comments'] }}
- **New Documents Uploaded:** {{ $data['documentCount'] }}
- **Total Documents in Record:** {{ $data['totalDocuments'] }}

@if(isset($data['link']))
You can view the details [here]({{ $data['link'] }}).
@endif

---

Thanks & Regards,
 
**PCB Monitoring Team**
**MHCPL,Leagal Dept.
@endcomponent
