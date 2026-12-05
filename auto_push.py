import subprocess

def run_git(command):
    result = subprocess.run(command)
    return result.returncode == 0


message = input("Commit message: ").strip()

if not message:
    message = "Update"

if (run_git(["git", "add", "."])):
    
    if(run_git(["git", "commit", "-m", message])):

        if(run_git(["git", "push"])):
            print("Done!")
        else:
            print("Failed to push")

    else:
        print("Commit failed not pushing")

else:
    print("Add failed")


