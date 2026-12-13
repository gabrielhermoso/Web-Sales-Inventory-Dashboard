import subprocess

def run_git(command):
    result = subprocess.run(command)
    return result.returncode == 0

def build_message():

    statusResult = subprocess.run(
        ["git", "status", "--short" ],
        capture_output=True,
        text=True
        )

    results = statusResult.stdout.splitlines()

    clean = []
    for result in results:
        clean.append(result[3:])



    if len(clean) == 0:
        return None
        

    word = "file: " if len(clean) == 1 else "files: "
    message = "Update " + str(len(clean)) + " " + word + ", ".join(clean)
    return message

message = build_message()

if message is None:
    print("Nothing to commit")
    exit()

print(message)

custom = input("Commit Message (Enter to use auto): ")
if custom:
    message = custom

if (run_git(["git", "add", "."])):
    
    if(run_git(["git", "commit", "-m", message])):

        if(run_git(["git", "pull", "--rebase"])):

            if(run_git(["git", "push"])):
                print("Done!")
            else:
                print("Failed to push")
        else:
            print("Failed to rebase")
    else:
        print("Commit failed not pushing")

else:
    print("Add failed")


