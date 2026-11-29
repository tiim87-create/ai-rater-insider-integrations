# Community acceptance tests — staging only
Registration remains closed. No synthetic engagement on production.
1. Create a clearly marked topic `[TEST] Task availability discussion` in TELUS Task Availability & NTA (#24), explicit tags `nta`, `workload`. Body: `Staging test only. This is not a real report of task availability.` Verify Latest and NTA include it, Earnings excludes it, Unanswered includes it before reply.
2. Add a clearly marked test reply; verify Unanswered excludes topic after approved reply and recent activity updates.
3. Create a private test topic and an unapproved test topic. Neither title nor URL nor counts should leak into portal feeds for guest or ordinary member. Verify inaccessible forum too. Check cache across admin and guest sessions.
4. Check tag representation, links, filter clearing and preservation across modes. Verify all vendor layouts and repeat registry apply.
5. Remove test content via authorized moderation before production rollout; do not auto-delete existing content. Record observed results separately. No tests executed by this commit.
